<?php

namespace Database\Factories;

use App\Models\Report;
use App\Models\Share;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ShareFactory extends Factory
{
    protected $model = Share::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'report_id' => Report::factory(),
            'token_hash' => hash('sha256', (string) Str::uuid()),
            'expires_at' => now()->addDays(7),
            'revoked_at' => null,
        ];
    }
}
