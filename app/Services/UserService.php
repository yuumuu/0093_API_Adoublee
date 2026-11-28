<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function index(array $filters): Builder
    {
        $query = User::query();

        if (! empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', '%'.$filters['search'].'%')
                    ->orWhere('email', 'like', '%'.$filters['search'].'%');
            });
        }
        if (! empty($filters['role'])) {
            $query->where('role', $filters['role']);
        }
        if (isset($filters['is_active'])) {
            $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
        }

        return $query->latest();
    }

    public function show(User $user): User
    {
        return $user;
    }

    public function store(array $data): User
    {
        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'] ?? 'user',
            'is_active' => isset($data['is_active']) ? (bool) $data['is_active'] : true,
        ]);
    }

    public function update(User $user, array $data): User
    {
        $payload = [];
        if (isset($data['name'])) {
            $payload['name'] = $data['name'];
        }
        if (isset($data['email'])) {
            $payload['email'] = $data['email'];
        }
        if (isset($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }
        if (isset($data['role'])) {
            $payload['role'] = $data['role'];
        }
        if (isset($data['is_active'])) {
            $payload['is_active'] = (bool) $data['is_active'];
        }

        $user->update($payload);

        return $user->fresh();
    }

    public function destroy(User $user): void
    {
        $user->delete();
    }

    public function toggleActive(User $user): User
    {
        $user->update(['is_active' => ! $user->is_active]);

        return $user->fresh();
    }
}
