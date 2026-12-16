<?php

namespace Database\Factories;

use App\Models\Consumer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Consumer>
 */
class ConsumerFactory extends Factory
{
    protected $model = Consumer::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_no' => 'TEST-'.fake()->unique()->numerify('####-####'),
            'consumer_type' => Consumer::TYPE_RESIDENTIAL,
            'name' => fake()->name(),
            'location' => fake()->streetAddress(),
            'contacts' => fake()->numerify('09#########'),
            'reader_id' => 'ZONE'.fake()->numberBetween(1, 12),
            'meter_id' => 'MTR-'.fake()->unique()->numerify('######'),
            'is_registered' => true,
            'has_senior_discount' => false,
            'has_franchise_discount' => false,
            'payment_mode' => 'Cash',
            'is_active' => true,
        ];
    }

    public function commercial(): static
    {
        return $this->state(fn () => [
            'consumer_type' => Consumer::TYPE_COMMERCIAL,
            'has_franchise_discount' => true,
        ]);
    }

    public function senior(): static
    {
        return $this->state(fn () => ['has_senior_discount' => true]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
