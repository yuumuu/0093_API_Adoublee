<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::updateOrCreate(
            ['email' => (string) config('adoublee.admin_email', 'admin@example.com')],
            [
                'name' => (string) config('adoublee.admin_name', 'Administrator'),
                'password' => Hash::make((string) config('adoublee.admin_password', 'password')),
                'role' => 'admin',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
