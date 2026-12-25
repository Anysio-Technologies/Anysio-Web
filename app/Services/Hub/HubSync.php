<?php

namespace App\Services\Hub;

use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Site;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Keeps Web's copies of the account, its Anysio Web subscriptions and invoices in step with Hub.
 * Fed by sign-in (/api/v1/me), the signed webhooks and an explicit refresh. Older updates never win.
 */
class HubSync
{
    public const PRODUCT = 'web';

    private const PAY_TO_CACHE_KEY = 'hub.pay-to';

    public function __construct(private readonly HubClient $hub) {}

    /** Creates or updates the local account from Hub's user payload. */
    public function syncUser(array $hubUser): User
    {
        $user = User::firstOrNew(['hub_user_id' => $hubUser['id']]);
        $updatedAt = isset($hubUser['updated_at']) ? self::time($hubUser['updated_at']) : null;
        if ($user->hub_updated_at && $updatedAt && $user->hub_updated_at->gt($updatedAt)) {
            return $user; // an older event arrived late: it must not bring back removed admin access or a paused account
        }
        $user->fill([
            'hub_updated_at' => $updatedAt ?? $user->hub_updated_at,
            'name' => $hubUser['name'],
            'email' => $hubUser['email'],
            'country' => $hubUser['country'] ?? null,
            'status' => $hubUser['status'] ?? User::STATUS_ACTIVE,
            'email_verified_at' => isset($hubUser['email_verified_at']) ? self::time($hubUser['email_verified_at']) : null,
            'is_platform_admin' => (bool) ($hubUser['is_platform_admin'] ?? false),
        ])->save();

        if (! $user->isActive()) {
            // Paused on Hub: end every open session at once.
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        return $user;
    }

    /** From a webhook: only for accounts that have signed in here before. */
    public function syncUserIfKnown(array $hubUser): void
    {
        if (User::where('hub_user_id', $hubUser['id'] ?? null)->exists()) {
            $this->syncUser($hubUser);
        }
    }

    public function syncSubscription(array $data, ?User $user = null): ?Subscription
    {
        if (($data['product'] ?? null) !== self::PRODUCT) {
            return null;
        }
        $user ??= User::where('hub_user_id', $data['user_id'] ?? null)->first();
        if (! $user) {
            return null; // has not signed in to Web yet; sign-in loads it
        }

        return DB::transaction(function () use ($data, $user) {
            $subscription = Subscription::whereKey($data['id'])->lockForUpdate()->first() ?? new Subscription(['id' => $data['id']]);
            if ($subscription->exists && $subscription->user_id !== $user->id) {
                return $subscription; // never move a subscription to another account
            }
            $updatedAt = isset($data['updated_at']) ? self::time($data['updated_at']) : now();
            if ($subscription->hub_updated_at && $subscription->hub_updated_at->gt($updatedAt)) {
                return $subscription; // an older event arrived late
            }

            $reference = (string) ($data['reference'] ?? '');
            $subscription->fill([
                'user_id' => $user->id,
                'reference' => $reference,
                'label' => $data['label'] ?? null,
                'status' => $data['status'],
                'plan_name' => $data['plan']['name'] ?? null,
                'currency' => $data['currency'] ?? 'MYR',
                'price' => (int) ($data['price'] ?? 0),
                'trial_ends_at' => $data['trial_ends_at'] ?? null,
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'hub_updated_at' => $updatedAt,
            ]);
            // The website it pays for: reference is the site id, and only the owner's own site counts.
            $subscription->site_id = $reference !== '' && Site::whereKey($reference)->where('user_id', $user->id)->exists()
                ? $reference : null;
            $subscription->save();

            return $subscription;
        });
    }

    public function syncInvoice(array $data, ?User $user = null): ?Invoice
    {
        if (($data['product'] ?? null) !== self::PRODUCT) {
            return null;
        }
        $user ??= User::where('hub_user_id', $data['user_id'] ?? null)->first();
        if (! $user) {
            return null;
        }

        return DB::transaction(function () use ($data, $user) {
            $invoice = Invoice::whereKey($data['id'])->lockForUpdate()->first() ?? new Invoice(['id' => $data['id']]);
            if ($invoice->exists && $invoice->user_id !== $user->id) {
                return $invoice;
            }
            $updatedAt = isset($data['updated_at']) ? self::time($data['updated_at']) : now();
            if ($invoice->hub_updated_at && $invoice->hub_updated_at->gt($updatedAt)) {
                return $invoice;
            }

            $invoice->fill([
                'user_id' => $user->id,
                'subscription_id' => $data['subscription_id'],
                'invoice_no' => $data['invoice_no'],
                'description' => $data['description'] ?? '',
                'currency' => $data['currency'] ?? 'MYR',
                'total_amount' => (int) $data['total_amount'],
                'amount_paid' => (int) $data['amount_paid'],
                'amount_balance' => (int) $data['amount_balance'],
                'status' => $data['status'],
                'due_date' => $data['due_date'] ?? null,
                'paid_at' => isset($data['paid_at']) ? self::time($data['paid_at']) : null,
                'issued_at' => isset($data['created_at']) ? self::time($data['created_at']) : ($invoice->issued_at ?? now()),
                'hub_updated_at' => $updatedAt,
            ])->save();

            // Receipts uploaded here carry the same id on Hub: show Anysio's decision on them.
            foreach ($data['payments'] ?? [] as $hubPayment) {
                if (in_array($hubPayment['status'] ?? null, [InvoicePayment::STATUS_APPROVED, InvoicePayment::STATUS_REJECTED], true)) {
                    InvoicePayment::whereKey($hubPayment['id'])->where('invoice_id', $invoice->id)->update([
                        'status' => $hubPayment['status'],
                        'remarks' => $hubPayment['remarks'] ?? null,
                        'reviewed_at' => isset($hubPayment['reviewed_at']) ? self::time($hubPayment['reviewed_at']) : now(),
                    ]);
                }
            }

            return $invoice;
        });
    }

    /** Loads everything for one account from Hub (after sign-in, or when the customer presses "Check again"). */
    public function refresh(User $user, ?array $subscriptions = null): void
    {
        foreach ($subscriptions ?? $this->hub->subscriptions($user->hub_user_id) as $subscription) {
            $this->syncSubscription($subscription, $user);
        }

        try {
            $result = $this->hub->invoices($user->hub_user_id);
        } catch (HubException $e) {
            report($e); // invoices also arrive by webhook; the portal still works without this refresh

            return;
        }
        foreach ($result['invoices'] as $invoice) {
            $this->syncInvoice($invoice, $user);
        }
        if (array_filter($result['pay_to'])) {
            Cache::forever(self::PAY_TO_CACHE_KEY, $result['pay_to']);
        }
    }

    /** @return array{company?: ?string, bank_name?: ?string, bank_account_name?: ?string, bank_account_no?: ?string} */
    public function payTo(): array
    {
        return (array) Cache::get(self::PAY_TO_CACHE_KEY, []);
    }

    /** Hub sends times with its own offset; the database stores them without one, so bring them to this app's timezone. */
    private static function time(string $value): Carbon
    {
        return Carbon::parse($value)->setTimezone(config('app.timezone'));
    }
}
