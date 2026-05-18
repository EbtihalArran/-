<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        return [
            'user_name' => $this->faker->userName,           // Generates a random username
            'phonenumber' => $this->faker->unique()->phoneNumber, // Unique phone number
            'password' => Hash::make('password'),           // Hash a default password
            'email' => $this->faker->unique()->safeEmail,
            'role'=>$this->faker->randomElement(['admin','user']),
            'created_at' => now(),                          // Current timestamp
            'updated_at' => now(),                          // Current timestamp
        ];
    }
}
