<?php

namespace App\Support;

use GuzzleHttp\Middleware;
use Illuminate\Support\Str;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Sends a Gemini request again when Google answers "busy" (503). A quota error (429)
 * is not retried: asking again only spends more of the quota.
 */
class GeminiRetry
{
    private const RETRIES = 2;

    /** An HTTP client middleware; every other host passes through untouched. */
    public static function middleware(): callable
    {
        return Middleware::retry(
            static fn (int $retries, RequestInterface $request, ?ResponseInterface $response = null): bool => $retries < self::RETRIES
                && $response?->getStatusCode() === 503
                && Str::startsWith((string) $request->getUri(), array_map(
                    static fn (string $key): string => rtrim((string) config("services.gemini.{$key}"), '/').'/',
                    ['base_url', 'agent_base_url'],
                )),
            static fn (int $retries): int => $retries * 2000, // milliseconds: 2s, then 4s
        );
    }
}
