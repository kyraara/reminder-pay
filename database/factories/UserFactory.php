<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->firstName(),
            'username' => fake()->unique()->lexify('user??????'),
            'password' => 'sandi-uji-123',
            'role' => 'member',
        ];
    }
}
