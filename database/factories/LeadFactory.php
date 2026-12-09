<?php

namespace Database\Factories;

use App\Models\Lead;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Хотя бы одно из email / phone есть всегда, как требует API
        $contact = fake()->randomElement(['both', 'both', 'both', 'email', 'phone']);
        $email = $contact !== 'phone' ? fake()->unique()->safeEmail() : null;
        $phone = $contact !== 'email' ? fake()->numerify('+79#########') : null;
        $name = fake()->optional(0.9)->name();
        $createdAt = fake()->dateTimeBetween('-30 days');

        return [
            'site_id' => Site::factory(),
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'payload' => fn (array $attributes) => array_filter([
                'name' => $attributes['name'],
                'email' => $attributes['email'],
                'phone' => $attributes['phone'],
                'site' => Site::find($attributes['site_id'])?->domain,
                'message' => fake()->optional(0.4)->sentence(),
            ], fn ($value) => $value !== null),
            'ip' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ];
    }
}
