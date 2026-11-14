<?php

namespace App\Providers;

use App\Auth\JwtGuard;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

class JwtServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(JwtService::class, function ($app) {
            return new JwtService(
                config('jwt.secret'),
                config('jwt.access_ttl_minutes'),
            );
        });

        $this->app->singleton('auth.guard.jwt', function ($app) {
            $userProvider = new EloquentUserProvider(
                $app->make('hash'),
                config('auth.providers.users.model', User::class),
            );

            return new JwtGuard(
                $userProvider,
                $app->make(JwtService::class),
                $app->make(Request::class),
            );
        });
    }

    public function boot(): void
    {
        $this->app->extend('auth', function ($auth) {
            $auth->extend('jwt', function ($app, $name, array $config) {
                return $app->make('auth.guard.jwt');
            });

            return $auth;
        });
    }
}
