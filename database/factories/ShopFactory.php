<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Shop>
 */
class ShopFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        return [
            'name' => $this->faker->company(), // Fake shop name
            'description' => $this->faker->optional()->sentence(10), // Optional short description
            'user_id' => \App\Models\User::factory(), // Associate with a user
            'image' => $this->faker->optional()->imageUrl(640, 480, 'shops', true), // Optional placeholder image
            'created_at' => now(), // Current timestamp
            'updated_at' => now(), // Current timestamp
        ];
    }
}
