<?php

namespace App\Providers;

use App\Models\Ticket;
use App\Models\TicketReply;
use App\Observers\AutomationObserver;
use App\Support\AiMeter;
use App\Support\GeminiRetry;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Client\Events\ResponseReceived;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Ticket::observe(AutomationObserver::class);
        TicketReply::observe(AutomationObserver::class);

        Password::defaults(static function (): Password {
            return Password::min(8);
        });

        RateLimiter::for('api', static function (Request $request): Limit {
            return Limit::perMinute(60)->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });

        RateLimiter::for('web', static function (Request $request): Limit {
            return Limit::perMinute(60)->by($request->ip());
        });

        RateLimiter::for('login', static function (Request $request): array {
            $email = Str::transliterate(Str::lower(trim((string) $request->input('email', ''))));

            return [
                Limit::perMinute(5)->by($email.'|'.$request->ip()),
                Limit::perMinute(20)->by($request->ip()),
            ];
        });

        RateLimiter::for('register', static function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('inbound', static function (Request $request): Limit {
            return Limit::perMinute(120)->by((string) $request->route('token'));
        });

        RateLimiter::for('widget', static function (Request $request): array {
            return [
                Limit::perMinute(8)->by('ip|'.$request->ip()),
                Limit::perMinute(60)->by('key|'.$request->route('key')),
            ];
        });

        RateLimiter::for('help', static fn (Request $request): Limit => Limit::perMinute(30)->by($request->ip()));

        RateLimiter::for('scim', static fn (Request $request): Limit => Limit::perMinute(120)->by($request->ip()));

        // A deactivated account's tokens stop working, however they were issued.
        Sanctum::authenticateAccessTokensUsing(static fn ($token, bool $isValid): bool => $isValid && ! $token->tokenable?->deactivated_at);

        Http::globalMiddleware(GeminiRetry::middleware());

        // Every Gemini response is counted. Streamed ones are counted by their reader.
        Event::listen(static function (ResponseReceived $event): void {
            $url = $event->request->url();
            $isGemini = Str::startsWith($url, array_map(
                static fn (string $key): string => rtrim((string) config("services.gemini.{$key}"), '/').'/',
                ['base_url', 'agent_base_url'],
            ));
            $data = $event->request->data();

            if ($isGemini && $event->response->successful() && empty($data['stream'])) {
                $model = $data['model'] ?? Str::before(Str::afterLast($url, '/'), ':');
                AiMeter::recordCurrent((string) $model, $event->response->json('usage'));
            }
        });

        RateLimiter::for('assistant', static function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });

        RateLimiter::for('summarize', static function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });
    }
}
