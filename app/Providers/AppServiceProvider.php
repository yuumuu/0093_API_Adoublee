<?php

namespace App\Providers;

use App\Contracts\AiSummarizer;
use App\Services\Ai\FakeAiSummarizer;
use App\Services\Ai\OpenAiSummarizer;
use Carbon\CarbonImmutable;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AiSummarizer::class, function () {
            if (config('adoublee.ai_provider') === 'fake') {
                return new FakeAiSummarizer();
            }

            return new OpenAiSummarizer(
                new Client(),
                (string) config('adoublee.ai_base_url', 'https://api.openai.com/v1'),
                (string) config('adoublee.ai_api_key', ''),
                (string) config('adoublee.ai_model', 'gpt-4o-mini'),
                (int) config('adoublee.ai_timeout_seconds', 30),
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
