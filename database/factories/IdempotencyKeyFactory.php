<?php

namespace Database\Factories;

use App\Models\IdempotencyKey;
use App\Models\Link;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IdempotencyKey>
 */
class IdempotencyKeyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => fake()->uuid(),
            'request_hash' => hash('sha256', fake()->sentence()),
            'link_code' => Link::factory(),
            'expires_at' => now()->addDay(),
        ];
    }
}
