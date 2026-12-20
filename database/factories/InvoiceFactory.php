<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Invoice> */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'id' => strtolower((string) Str::ulid()),
            'subscription_id' => Subscription::factory(),
            'user_id' => fn (array $a) => Subscription::find($a['subscription_id'])->user_id,
            'invoice_no' => 'INV-'.fake()->unique()->numerify('######'),
            'description' => 'Anysio Web Website subscription (monthly)',
            'currency' => 'MYR',
            'total_amount' => 25000,
            'amount_paid' => 0,
            'amount_balance' => 25000,
            'status' => 'unpaid',
            'due_date' => today()->addWeek(),
            'issued_at' => now(),
        ];
    }
}
