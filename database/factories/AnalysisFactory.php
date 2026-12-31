<?php

namespace Database\Factories;

use App\Models\Analysis;
use App\Models\Config;
use App\Models\Source;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AnalysisFactory extends Factory
{
    protected $model = Analysis::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'source_id' => Source::factory(),
            'config_id' => Config::factory(),
            'label' => $this->faker->word(),
            'status' => $this->faker->randomElement(['queued', 'processing', 'done', 'failed']),
            'ai_status' => 'pending',
            'ai_error' => null,
            'ai_retry_after_at' => null,
            'ai_consent_at' => now(),
            'error_message' => null,
            'hidden_at' => null,
            'started_at' => null,
            'finished_at' => null,
        ];
    }
}
