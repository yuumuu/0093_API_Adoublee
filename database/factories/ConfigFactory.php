<?php

namespace Database\Factories;

use App\Models\Config;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ConfigFactory extends Factory
{
    protected $model = Config::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => $this->faker->word(),
            'key_columns' => ['email'],
            'normalize_case' => true,
            'normalize_trim' => true,
        ];
    }
}
