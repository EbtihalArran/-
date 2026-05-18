<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        return [
            'name' => $this->faker->unique()->word, 
            'description' => $this->faker->optional()->sentence(10), // Optional short description
            'price' => $this->faker->randomFloat(2, 5, 500), // Random price between 5.00 and 500.00
            'quantity' => $this->faker->numberBetween(0, 100), // Random stock quantity
            'image' => $this->faker->optional()->imageUrl(640, 480, 'products', true), // Optional product image URL
            'category_id' => \App\Models\Category::factory(), // Associate with a category
            'brand_id' => \App\Models\Brand::factory(), // Associate with a brand
            'shop_id' => \App\Models\Shop::factory(), // Associate with a shop
            'created_at' => now(), // Current timestamp
            'updated_at' => now(), // Current timestamp
        ];
    }
}
