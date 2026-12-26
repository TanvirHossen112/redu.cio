<?php

namespace Database\Factories;

use App\Models\Link;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Link>
 */
class LinkFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $expiresAt = now()->addDays(30);

        return [
            'code' => Str::random(7),
            'long_url' => fake()->url(),
            'is_custom' => false,
            'is_active' => true,
            'delete_token_hash' => Hash::make(Str::random(64)),
            'expires_at' => $expiresAt,
            'purge_at' => $expiresAt->copy()->addDays(30),
        ];
    }

    /**
     * Indicate that the link uses a custom alias.
     */
    public function custom(): static
    {
        return $this->state(fn (array $attributes): array => [
            'code' => fake()->unique()->slug(2),
            'is_custom' => true,
        ]);
    }

    /**
     * Indicate that the link has been deactivated.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the link has expired.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'expires_at' => now()->subDay(),
            'purge_at' => now()->addDays(29),
        ]);
    }
}
