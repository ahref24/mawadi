<?php

namespace Database\Factories;

use App\Models\Billing;
use App\Models\Consumer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Billing>
 */
class BillingFactory extends Factory
{
    protected $model = Billing::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'consumer_id' => Consumer::factory(),
            'account_no' => 'TEST-'.fake()->unique()->numerify('####-####'),
            'zone' => 'ZONE'.fake()->numberBetween(1, 12),
            'start_day' => fake()->numberBetween(1, 28),
            'prev_reading_date' => now()->subMonth()->toDateString(),
            'prev_reading' => 100,
            'new_reading_date' => null,
            'new_reading' => null,
            'consume' => null,
            'rate' => null,
            'penalty' => 0,
            'sc_discount' => 0,
            'ft_discount' => 0,
            'arrears' => 0,
            'installment_balance' => 0,
            'extra_materials' => 0,
            'status' => Billing::STATUS_OPEN,
            'new_register' => 'N',
            'is_active' => true,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'new_reading_date' => now()->toDateString(),
            'new_reading' => 110,
            'consume' => 10,
            'rate' => 200,
            'due_date' => now()->addDays(10)->toDateString(),
            'status' => Billing::STATUS_PENDING,
        ]);
    }

    public function forCashier(): static
    {
        return $this->pending()->state(fn () => [
            'status' => Billing::STATUS_FOR_CASHIER,
        ]);
    }
}
