<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class HubWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_unsigned_or_wrongly_signed_events_are_refused(): void
    {
        $this->postJson('http://hub-target.internal/hub/webhook', ['id' => 'x', 'event' => 'user.updated'])->assertUnauthorized();
        $this->call('POST', 'http://hub-target.internal/hub/webhook', [], [], [], [
            'HTTP_X_ANYSIO_SIGNATURE' => 't='.time().',v1='.str_repeat('a', 64), 'CONTENT_TYPE' => 'application/json',
        ], '{"id":"x"}')->assertUnauthorized();
    }

    /** Anysio approves the receipt on Hub: the invoice is paid, the subscription active, and the website opens again. */
    public function test_approved_payment_unlocks_the_website(): void
    {
        $site = Site::factory()->lapsed()->published('back-online')->create();
        $subscription = $site->subscription;
        $invoice = Invoice::factory()->create(['subscription_id' => $subscription->id]);
        $payment = $invoice->payments()->forceCreate(['id' => strtolower((string) Str::ulid()), 'invoice_id' => $invoice->id, 'user_id' => $site->user_id, 'proof_path' => 'r.jpg', 'status' => 'pending']);
        $this->get('http://back-online.anysio.test/')->assertStatus(503);

        $this->sendEvent('invoice.updated', [
            'id' => $invoice->id, 'product' => 'web', 'subscription_id' => $subscription->id, 'user_id' => $site->user->hub_user_id,
            'currency' => 'MYR', 'invoice_no' => $invoice->invoice_no, 'description' => $invoice->description,
            'total_amount' => 25000, 'amount_paid' => 25000, 'amount_balance' => 0, 'status' => 'paid',
            'due_date' => today()->toDateString(), 'paid_at' => now()->toIso8601String(), 'created_at' => now()->subDays(8)->toIso8601String(),
            'payments' => [['id' => $payment->id, 'status' => 'approved', 'remarks' => null, 'reviewed_at' => now()->toIso8601String()]],
            'updated_at' => now()->toIso8601String(),
        ])->assertOk();
        $this->sendEvent('subscription.updated', [
            'id' => $subscription->id, 'product' => 'web', 'user_id' => $site->user->hub_user_id, 'reference' => $site->id,
            'label' => $site->name, 'currency' => 'MYR', 'price' => 25000, 'status' => 'active', 'trial_ends_at' => today()->subDay()->toDateString(),
            'start_date' => today()->toDateString(), 'end_date' => today()->addMonth()->toDateString(), 'plan' => ['name' => 'Website'],
            'updated_at' => now()->toIso8601String(),
        ])->assertOk();

        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame(InvoicePayment::STATUS_APPROVED, $payment->fresh()->status);
        $this->assertTrue($site->fresh()->isUsable());
        $this->get('http://back-online.anysio.test/')->assertOk();
    }

    public function test_a_newer_event_wins_when_hub_runs_in_another_timezone(): void
    {
        $site = Site::factory()->onTrial()->create();
        $event = fn (string $status, \DateTimeInterface $at) => $this->sendEvent('subscription.updated', [
            'id' => $site->subscription->id, 'product' => 'web', 'user_id' => $site->user->hub_user_id, 'reference' => $site->id,
            'status' => $status, 'end_date' => today()->addMonth()->toDateString(), 'updated_at' => $at->format(DATE_ATOM),
        ])->assertOk();

        $event('pending', now()->subMinute()->setTimezone('+14:00'));
        $event('active', now()->setTimezone('+14:00'));

        $this->assertSame('active', $site->subscription->fresh()->status);
    }

    public function test_events_are_applied_once_and_old_ones_never_win(): void
    {
        $site = Site::factory()->onTrial()->create();
        $subscription = $site->subscription;
        $payload = fn (string $status, string $at) => [
            'id' => $subscription->id, 'product' => 'web', 'user_id' => $site->user->hub_user_id, 'reference' => $site->id,
            'status' => $status, 'end_date' => today()->addMonth()->toDateString(), 'updated_at' => $at,
        ];

        $this->sendEvent('subscription.updated', $payload('active', now()->toIso8601String()), 'evt-1')->assertOk();
        $this->sendEvent('subscription.updated', $payload('cancelled', now()->subHour()->toIso8601String()), 'evt-2')->assertOk();
        $this->assertSame('active', $subscription->fresh()->status);

        $this->sendEvent('subscription.updated', $payload('cancelled', now()->addMinute()->toIso8601String()), 'evt-1')
            ->assertJson(['message' => 'Already processed.']);
        $this->assertSame('active', $subscription->fresh()->status);
    }

    public function test_other_products_and_unknown_accounts_are_ignored(): void
    {
        $site = Site::factory()->onTrial()->create();

        $this->sendEvent('subscription.updated', ['id' => $site->subscription->id, 'product' => 'pms', 'user_id' => $site->user->hub_user_id, 'status' => 'cancelled'])->assertOk();
        $this->sendEvent('invoice.updated', ['id' => 'x', 'product' => 'web', 'user_id' => 'someone-else'])->assertOk();

        $this->assertSame('trialing', $site->subscription->fresh()->status);
        $this->assertSame(0, Invoice::count());
    }

    public function test_paused_account_loses_its_sessions(): void
    {
        $site = Site::factory()->onTrial()->create();

        $this->sendEvent('user.updated', ['id' => $site->user->hub_user_id, 'name' => 'X', 'email' => 'x@example.com', 'status' => 'suspended', 'email_verified_at' => now()->toIso8601String()])->assertOk();

        $this->actingAs($site->user->fresh())->get(route('sites.edit', $site))->assertForbidden()->assertSee('paused');
    }

    private function sendEvent(string $event, array $data, ?string $id = null)
    {
        $body = json_encode(['id' => $id ?? (string) Str::uuid(), 'event' => $event, 'data' => $data]);
        $t = time();

        return $this->call('POST', 'http://hub-target.internal/hub/webhook', [], [], [], [
            'HTTP_X_ANYSIO_SIGNATURE' => "t={$t},v1=".hash_hmac('sha256', "{$t}.{$body}", 'webhook-secret'),
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
        ], $body);
    }
}
