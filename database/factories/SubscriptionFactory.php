<?php

namespace Database\Factories;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Subscription> */
class SubscriptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'id' => strtolower((string) Str::ulid()),
            'user_id' => User::factory(),
            'reference' => '',
            'status' => 'trialing',
            'plan_name' => 'Website',
            'currency' => 'MYR',
            'price' => 25000,
            'trial_ends_at' => today()->addMonth(),
            'start_date' => today(),
            'end_date' => today()->addMonth(),
        ];
    }
}
