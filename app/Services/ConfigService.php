<?php

namespace App\Services;

use App\Models\Config;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ConfigService
{
    public function index(User $user, array $filters): Builder
    {
        $query = Config::query();
        if (! $user->isAdmin()) {
            $query->where('user_id', $user->id);
        }

        if (! empty($filters['search'])) {
            $query->where('name', 'like', '%'.$filters['search'].'%');
        }

        return $query->latest();
    }

    public function store(User $user, array $data): Config
    {
        return Config::create([
            'user_id' => $user->id,
            'name' => $data['name'],
            'key_columns' => $data['key_columns'],
            'normalize_case' => (bool) ($data['normalize_case'] ?? true),
            'normalize_trim' => (bool) ($data['normalize_trim'] ?? true),
        ]);
    }

    public function show(User $user, Config $config): Config
    {
        return $config;
    }

    public function update(Config $config, array $data): Config
    {
        $payload = [];
        if (isset($data['name'])) {
            $payload['name'] = $data['name'];
        }
        if (isset($data['key_columns'])) {
            $payload['key_columns'] = $data['key_columns'];
        }
        if (isset($data['normalize_case'])) {
            $payload['normalize_case'] = (bool) $data['normalize_case'];
        }
        if (isset($data['normalize_trim'])) {
            $payload['normalize_trim'] = (bool) $data['normalize_trim'];
        }

        $config->update($payload);

        return $config;
    }

    public function destroy(Config $config): void
    {
        $config->delete();
    }
}
