<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const SUPPORTED_LOCALES = ['en', 'ar'];

    public const COOKIE_NAME = 'helpdesk_locale';

    /**
     * Resolve and apply the active request locale (Arabic or English).
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $queryLocale = $this->normalizeLocale($request->query('lang'));
        $headerLocale = $this->normalizeLocale($request->header('X-Locale'));
        $cookieLocale = $this->normalizeLocale($request->cookie(self::COOKIE_NAME));
        $acceptLocale = $this->parseAcceptLanguage($request->header('Accept-Language'));
        $fallbackLocale = $this->normalizeLocale(config('app.locale', 'en')) ?? 'en';

        $locale = $queryLocale
            ?? $headerLocale
            ?? $cookieLocale
            ?? $acceptLocale
            ?? $fallbackLocale;

        app()->setLocale($locale);

        $response = $next($request);

        if ($queryLocale !== null && ! $request->is('api/*')) {
            $response->headers->setCookie(
                cookie()->make(
                    self::COOKIE_NAME,
                    $queryLocale,
                    60 * 24 * 365,
                    '/',
                    null,
                    $request->isSecure(),
                    false,
                    false,
                    'Lax',
                )
            );
        }

        return $response;
    }

    private function normalizeLocale(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $normalized = strtolower(trim($value));
        if ($normalized === '') {
            return null;
        }

        $base = explode('-', explode('_', $normalized)[0])[0];

        return in_array($base, self::SUPPORTED_LOCALES, true) ? $base : null;
    }

    private function parseAcceptLanguage(mixed $header): ?string
    {
        if (! is_string($header) || trim($header) === '') {
            return null;
        }

        foreach (explode(',', $header) as $segment) {
            $tag = trim(explode(';', $segment)[0]);
            $matched = $this->normalizeLocale($tag);
            if ($matched !== null) {
                return $matched;
            }
        }

        return null;
    }
}
