<?php

namespace Database\Factories;

use App\Models\Tariff;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tariff>
 */
class TariffFactory extends Factory
{
    protected $model = Tariff::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => Tariff::TYPE_RESIDENTIAL,
            'bracket' => fake()->numberBetween(1, 10),
            'consume' => fake()->unique()->numberBetween(1, 2000),
            'rate' => fake()->randomFloat(2, 50, 900),
            'is_shown' => true,
        ];
    }

    public function commercial(): static
    {
        return $this->state(fn () => ['type' => Tariff::TYPE_COMMERCIAL]);
    }

    public function hidden(): static
    {
        return $this->state(fn () => ['is_shown' => false]);
    }
}
