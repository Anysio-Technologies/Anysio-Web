<?php

namespace App\Services\Sites;

use App\Models\Site;
use App\Services\Hub\HubClient;
use App\Services\Hub\HubException;
use Illuminate\Validation\ValidationException;

/**
 * One free month per business. Before a website goes live (publish, new address, own domain) Hub is asked
 * whether another account already used its address, phone numbers or emails. Hub decides and remembers;
 * a paid website is only reported, never stopped.
 */
class FreeMonthGuard
{
    private const LABELS = ['host' => 'website address', 'phone' => 'phone number', 'email' => 'email address'];

    public function __construct(private readonly HubClient $hub, private readonly TemplateCatalog $templates) {}

    /**
     * @param  array<string, mixed>  $settings  the business details that visitors will see
     * @param  list<string|null>  $hosts  the addresses it will answer on
     *
     * @throws ValidationException in the "publish" error bag; key "free_month" offers to pay now
     */
    public function check(Site $site, array $settings, array $hosts): void
    {
        $subscription = $site->subscription;
        if (! $subscription) {
            throw ValidationException::withMessages(['hub' => 'This website has no plan yet, so it cannot go live.'])->errorBag('publish');
        }
        try {
            $matched = $this->hub->claimTrial($site->user->hub_user_id, $subscription->id, $this->identifiers($settings, $hosts));
        } catch (HubException $e) {
            if (! $subscription->isOnTrial()) {
                report($e);

                return;
            }
            throw ValidationException::withMessages(['hub' => $e->getMessage()])->errorBag('publish');
        }

        if ($matched !== []) {
            $what = collect($matched)->map(fn (string $type) => self::LABELS[$type] ?? $type)->join(', ', ' and ');
            throw ValidationException::withMessages(['free_month' => "Another Anysio account already used this {$what}, "
                .'and each business gets one free month. You can keep designing, and go live once you pay. If this is a mistake, please contact Anysio.'])->errorBag('publish');
        }
    }

    /** @return array{host: list<string>, phone: list<string>, email: list<string>} */
    private function identifiers(array $settings, array $hosts): array
    {
        // Sample contact details of a design say nothing about the customer.
        $samples = collect($this->templates->all())->flatMap(fn (Template $template) => $this->contacts($template->defaults()))->flip();
        $own = fn (array $values) => array_values(array_filter(array_unique($values), fn (string $value) => ! $samples->has($value)));

        return [
            'host' => array_values(array_filter($hosts)),
            'phone' => $own($this->phones($settings)),
            'email' => $own($this->emails($settings)),
        ];
    }

    /** @return list<string> */
    private function contacts(array $settings): array
    {
        return [...$this->phones($settings), ...$this->emails($settings)];
    }

    /** @return list<string> */
    private function phones(array $settings): array
    {
        return array_values(array_filter(array_column((array) ($settings['phones'] ?? []), 'e164')));
    }

    /** @return list<string> */
    private function emails(array $settings): array
    {
        return array_map(mb_strtolower(...), array_values(array_filter((array) ($settings['emails'] ?? []), is_string(...))));
    }
}
