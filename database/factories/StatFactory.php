<?php

namespace Database\Factories;

use App\Models\Link;
use App\Models\Stat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stat>
 */
class StatFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => Link::factory(),
            'clicks' => fake()->numberBetween(0, 1000),
            'last_click_at' => fake()->optional()->dateTimeBetween('-30 days'),
        ];
    }
}
