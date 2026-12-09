<?php

namespace Database\Factories;

use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Site>
 */
class SiteFactory extends Factory
{
    /**
     * Ключ по умолчанию для сайтов из фабрики (хеш считается один раз).
     */
    public const DEFAULT_API_KEY = 'test-api-key-0000000000000000000000000000';

    protected static ?string $defaultHash = null;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'domain' => fake()->unique()->domainName(),
            'api_key_hash' => static::$defaultHash ??= Hash::make(self::DEFAULT_API_KEY),
            'is_active' => true,
            'color' => fake()->randomElement(Site::COLORS),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Сайт с заданным открытым API-ключом.
     */
    public function withApiKey(string $key): static
    {
        return $this->state(fn (array $attributes) => [
            'api_key_hash' => Hash::make($key),
        ]);
    }
}
