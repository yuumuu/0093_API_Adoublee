<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AuditLogFactory extends Factory
{
    protected $model = AuditLog::class;

    public function definition(): array
    {
        return [
            'actor_id' => User::factory(),
            'action' => 'created',
            'target_type' => 'App\Models\User',
            'target_id' => 1,
            'ip' => '127.0.0.1',
        ];
    }
}
