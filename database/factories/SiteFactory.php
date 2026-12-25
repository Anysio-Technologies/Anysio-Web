<?php

namespace Database\Factories;

use App\Models\Site;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Site> */
class SiteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->company(),
            'template' => 'ago-advocates',
            'page' => null,
        ];
    }

    /** With a running free month (the usual state right after sign-up). */
    public function onTrial(int $daysLeft = 20): static
    {
        return $this->afterCreating(fn ($site) => Subscription::factory()->for($site->user)->create([
            'site_id' => $site->id, 'reference' => $site->id, 'status' => 'trialing',
            'trial_ends_at' => today()->addDays($daysLeft), 'end_date' => today()->addDays($daysLeft),
        ]));
    }

    /** Prepared by Anysio for a business that has not taken over yet: the free month has not started. */
    public function freeMonthNotStarted(): static
    {
        return $this->afterCreating(fn ($site) => Subscription::factory()->for($site->user)->create([
            'site_id' => $site->id, 'reference' => $site->id, 'status' => 'trialing',
            'trial_ends_at' => null, 'start_date' => null, 'end_date' => null,
        ]));
    }

    /** Free month over and unpaid. */
    public function lapsed(): static
    {
        return $this->afterCreating(fn ($site) => Subscription::factory()->for($site->user)->create([
            'site_id' => $site->id, 'reference' => $site->id, 'status' => 'pending',
            'trial_ends_at' => today()->subDay(), 'end_date' => today()->subDay(),
        ]));
    }

    public function published(string $subdomain): static
    {
        return $this->state(fn (array $attributes) => [
            'subdomain' => $subdomain,
        ])->afterCreating(function ($site) {
            $site->forceFill(['published' => [
                'name' => $site->name, 'template' => $site->template, 'content' => [], 'theme' => [],
            ], 'published_at' => now()])->save();
        });
    }
}
