<?php

namespace Database\Factories;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
class ApiTokenFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->admin(),
            'name' => fake()->word(),
            'token_hash' => hash('sha256', fake()->sha1()),
            'last_used_at' => null,
            'expires_at' => now()->addDays(30),
        ];
    }
}
