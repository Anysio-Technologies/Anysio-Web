<?php

namespace App\Services\Sites\Prepared;

use App\Models\Site;
use App\Rules\Subdomain;
use App\Services\Hub\HubClient;
use App\Services\Hub\HubSync;
use App\Services\Sites\Builder\PageSchema;
use App\Services\Sites\TemplateCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Gives a prepared business its own Hub account, subscription and draft website. The website is never
 * published here, and the free month has not started: an admin does both when the business takes over.
 */
class PreparedWebsites
{
    public const CREATED = 'created';

    public const REFRESHED = 'refreshed';

    public const KEPT = 'kept';

    public const DELETED = 'deleted';

    public function __construct(
        private readonly HubClient $hub,
        private readonly HubSync $sync,
        private readonly TemplateCatalog $templates,
        private readonly PageSchema $schema,
        private readonly PreparedPictures $pictures,
    ) {}

    /**
     * The website as it would be saved; without $site, the business's own pictures show their fallback.
     *
     * @throws ValidationException when something in the file is not allowed
     */
    public function page(PreparedCustomer $customer, ?Site $site = null): array
    {
        return $this->schema->clean($this->pictures->resolve($customer, $site), $this->templates->find($customer->design), $site ?? new Site);
    }

    /**
     * Safe to run again: a website that exists is kept as it is, unless $refresh puts the prepared draft back.
     *
     * @return self::* what happened
     */
    public function import(PreparedCustomer $customer, bool $refresh = false): string
    {
        $page = $this->page($customer); // before Hub: a mistake in the file leaves nothing half-made
        ['user' => $hubUser, 'subscription' => $subscription] = $this->hub->prepareAccount(
            $customer->key, $customer->name, $customer->country, config('hub.prepared_plan_code'),
        );
        $user = $this->sync->syncUser($hubUser);

        // Hub remembers which website belongs to the subscription, also when this database was emptied.
        $siteId = (string) ($subscription['reference'] ?? '');
        if ($siteId === '') {
            $siteId = strtolower((string) Str::ulid());
            $subscription = $this->hub->updateSubscription($user->hub_user_id, $subscription['id'], ['reference' => $siteId]);
        }

        return DB::transaction(function () use ($customer, $page, $user, $siteId, $subscription, $refresh) {
            $site = Site::withTrashed()->find($siteId);
            $result = match (true) {
                $site === null => self::CREATED,
                $site->trashed() => self::DELETED,
                $refresh => self::REFRESHED,
                default => self::KEPT,
            };
            if ($result === self::CREATED) {
                $site = new Site(['name' => $customer->name, 'subdomain' => $this->freeAddress($customer->address)]);
                $site->id = $siteId;
                $site->user()->associate($user);
            }
            if (in_array($result, [self::CREATED, self::REFRESHED], true)) {
                $site->fill(['template' => $customer->design, 'page' => $page])->save();
                $site->update(['page' => $this->page($customer, $site)]); // uploads need a saved website
            }
            $this->sync->syncSubscription($subscription, $user);

            return $result;
        });
    }

    /** The suggested address, or none when somebody has it already (an admin picks another in the editor). */
    private function freeAddress(string $address): ?string
    {
        return Validator::make(['address' => $address], ['address' => [new Subdomain]])->passes() ? $address : null;
    }
}
