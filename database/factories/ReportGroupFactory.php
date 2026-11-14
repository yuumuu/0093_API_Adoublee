<?php

namespace Database\Factories;

use App\Models\Report;
use App\Models\ReportGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReportGroupFactory extends Factory
{
    protected $model = ReportGroup::class;

    public function definition(): array
    {
        return [
            'report_id' => Report::factory(),
            'key_value' => $this->faker->word(),
            'row_numbers' => [1, 2, 3],
            'row_count' => 3,
        ];
    }
}
