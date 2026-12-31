<?php

namespace App\Providers;

use App\Contracts\AiSummarizer;
use App\Services\Ai\FakeAiSummarizer;
use App\Services\Ai\OpenAiSummarizer;
use Carbon\CarbonImmutable;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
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
            $provider = config('adoublee.ai_provider');

            if ($provider === 'fake') {
                return new FakeAiSummarizer;
            }

            $baseUrl = (string) config('adoublee.ai_base_url', '');
            $model = (string) config('adoublee.ai_model', '');

            if ($provider === 'gemini') {
                if ($baseUrl === '' || $baseUrl === 'https://api.openai.com/v1') {
                    $baseUrl = 'https://generativelanguage.googleapis.com/v1beta/openai';
                }
                if ($model === '' || $model === 'gpt-4o-mini') {
                    $model = 'gemini-2.5-flash';
                }
            } else {
                $baseUrl = $baseUrl ?: 'https://api.openai.com/v1';
                $model = $model ?: 'gpt-4o-mini';
            }

            return new OpenAiSummarizer(
                new Client,
                $baseUrl,
                (string) config('adoublee.ai_api_key', ''),
                $model,
                (int) config('adoublee.ai_timeout_seconds', 30),
                (int) config('adoublee.ai_max_retries', 1),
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

        if (app()->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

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
