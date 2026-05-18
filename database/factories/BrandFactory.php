<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class BrandFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'name' => $this->faker->unique()->company(), // Generate a unique company name
            'description' => $this->faker->sentence(10), // Generate a short description
            'image' => $this->faker->imageUrl(640, 480, 'brands', true), // Generate a placeholder image URL
            'deleted_at' => null, // No soft delete by default
        ];
    }
}
