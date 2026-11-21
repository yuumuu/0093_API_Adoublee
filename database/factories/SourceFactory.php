<?php

namespace Database\Factories;

use App\Models\Source;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SourceFactory extends Factory
{
    protected $model = Source::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => $this->faker->randomElement(['file', 'link']),
            'name' => $this->faker->word(),
            'original_name' => $this->faker->word().'.csv',
            'storage_path' => null,
            'source_url' => null,
            'sheet_gid' => null,
            'columns' => ['nama', 'email', 'telepon'],
            'row_count' => $this->faker->numberBetween(1, 100),
            'status' => 'ready',
        ];
    }
}
