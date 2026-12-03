<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class OpenPlaySessionFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->words(3, true), 'session_date' => now('Asia/Manila')->format('Y-m-d'), 'scheduled_start_at' => now(), 'duration_minutes' => 180, 'court_count' => 3, 'target_score' => 11, 'win_by_two' => true, 'shuffle_mode' => 'balanced', 'status' => 'draft', 'created_by' => User::factory()];
    }
}
