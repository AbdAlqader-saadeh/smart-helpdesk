<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Handle an incoming request and attach security headers to the response.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->remove('X-Powered-By');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(self), geolocation=()');
        // The help widget is meant to sit inside other sites. It holds no login, so framing it is safe.
        $embeddable = $request->is('widget/*');
        if ($embeddable) {
            $response->headers->remove('X-Frame-Options');
        }
        // The API reference viewer (local development only) loads its scripts from a CDN.
        if (! (app()->environment('local') && $request->is('docs/api'))) {
            $response->headers->set('Content-Security-Policy', $this->buildContentSecurityPolicy($embeddable ? '*' : "'none'"));
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function buildContentSecurityPolicy(string $frameAncestors): string
    {
        $scriptSrc = "'self' 'unsafe-inline'";
        $styleSrc = "'self' 'unsafe-inline' https://fonts.googleapis.com";
        $connectSrc = "'self'";

        if (app()->environment('local') && file_exists(public_path('hot'))) {
            $scriptSrc .= ' http://localhost:5173 http://127.0.0.1:5173 http://[::1]:5173';
            $styleSrc .= ' http://localhost:5173 http://127.0.0.1:5173 http://[::1]:5173';
            $connectSrc .= ' ws://localhost:5173 ws://127.0.0.1:5173 ws://[::1]:5173 http://localhost:5173 http://127.0.0.1:5173 http://[::1]:5173';
        }

        if (config('broadcasting.default') === 'reverb') {
            $options = config('broadcasting.connections.reverb.options');
            $connectSrc .= ' '.($options['scheme'] === 'https' ? 'wss' : 'ws')."://{$options['host']}:{$options['port']}";
        }

        return implode('; ', [
            "default-src 'self'",
            "script-src {$scriptSrc}",
            "style-src {$styleSrc}",
            "font-src 'self' https://fonts.gstatic.com",
            "img-src 'self' data:",
            "connect-src {$connectSrc}",
            "frame-ancestors {$frameAncestors}",
            "base-uri 'self'",
            "form-action 'self'",
        ]);
    }
}
