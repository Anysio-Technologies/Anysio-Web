<?php

namespace App\Services\Sites;

use App\Models\Site;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Hub\HubClient;
use App\Services\Hub\HubSync;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Makes sure every paid-for (or free-month) subscription has its website, so a customer who adds
 * Anysio Web on Hub lands straight in the designer. Hub learns the website id as the subscription's reference.
 */
class SiteProvisioner
{
    public function __construct(private readonly HubClient $hub, private readonly HubSync $sync) {}

    /** @return int how many websites were created */
    public function ensureSites(User $user): int
    {
        $created = 0;
        $waiting = $user->subscriptions()->whereNull('site_id')->where('reference', '')
            ->where('status', '!=', Subscription::STATUS_CANCELLED)->get();

        foreach ($waiting as $subscription) {
            $siteId = strtolower((string) Str::ulid());
            $name = $subscription->label ?: $this->defaultName($user);
            // Hub first: if it says no, nothing half-made is left here.
            $hubSubscription = $this->hub->updateSubscription($user->hub_user_id, $subscription->id, [
                'reference' => $siteId, 'label' => $name,
            ]);
            $this->createSite($user, $siteId, $name, $hubSubscription);
            $created++;
        }

        return $created;
    }

    /** Another website on the same account, with a package code (Hub checks the code and the price). */
    public function addWebsite(User $user, string $planCode, string $name, ?string $ip): Site
    {
        $siteId = strtolower((string) Str::ulid());
        $hubSubscription = $this->hub->createSubscription($user->hub_user_id, $planCode, $siteId, $name, $ip);

        return $this->createSite($user, $siteId, $name, $hubSubscription);
    }

    private function createSite(User $user, string $siteId, string $name, array $hubSubscription): Site
    {
        return DB::transaction(function () use ($user, $siteId, $name, $hubSubscription) {
            $site = new Site(['name' => $name]);
            $site->id = $siteId;
            $site->user()->associate($user);
            $site->save();
            $this->sync->syncSubscription($hubSubscription, $user);

            return $site;
        });
    }

    private function defaultName(User $user): string
    {
        return $user->sites()->exists() ? 'My new website' : 'My website';
    }
}
