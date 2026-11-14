<?php

namespace Database\Factories;

use App\Models\Analysis;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReportFactory extends Factory
{
    protected $model = Report::class;

    public function definition(): array
    {
        return [
            'analysis_id' => Analysis::factory(),
            'user_id' => User::factory(),
            'title' => $this->faker->sentence(),
            'notes' => null,
            'summary' => 'Hasil analisis duplikasi data.',
            'duplicate_group_count' => $this->faker->numberBetween(0, 10),
            'affected_row_count' => $this->faker->numberBetween(0, 50),
            'ai_model' => null,
        ];
    }
}
