<?php

namespace App\Providers;

use App\Models\Analysis;
use App\Models\Config;
use App\Models\Report;
use App\Models\Share;
use App\Models\Source;
use App\Models\User;
use App\Policies\AnalysisPolicy;
use App\Policies\ConfigPolicy;
use App\Policies\ReportPolicy;
use App\Policies\SharePolicy;
use App\Policies\SourcePolicy;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        User::class => UserPolicy::class,
        Source::class => SourcePolicy::class,
        Config::class => ConfigPolicy::class,
        Analysis::class => AnalysisPolicy::class,
        Report::class => ReportPolicy::class,
        Share::class => SharePolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();

        Auth::extend('jwt', fn ($app, $name, array $config) => $app->make('auth.guard.jwt'));

        Gate::before(function (?User $user, string $ability): bool|null {
            if (! $user) {
                return null;
            }

            if ($user->isAdmin()) {
                return true;
            }

            return null;
        });

        Gate::define('admin.access', fn (?User $user): bool => $user instanceof User && $user->isAdmin());
    }
}
