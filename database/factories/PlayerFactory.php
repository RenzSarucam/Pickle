<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class PlayerFactory extends Factory
{
    public function definition(): array
    {
        return ['full_name' => fake()->name(), 'nickname' => null, 'skill_rating' => fake()->numberBetween(1, 5), 'is_active' => true];
    }
}
