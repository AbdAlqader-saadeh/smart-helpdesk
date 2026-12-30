<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LimitRequestSize
{
    /**
     * Reject incoming requests whose payload exceeds the configured byte limit.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Only file uploads may exceed the normal body limit.
        $isUpload = $request->isMethod('POST') && $request->is('api/tickets/*/attachments', 'api/transcribe');
        // Providers send whole emails, larger than anything the app itself posts.
        $maxBytes = max(1, match (true) {
            $isUpload => (int) config('security.max_upload_bytes', 2_200_000),
            $request->is('api/inbound/*') => (int) config('security.max_inbound_bytes', 524288),
            default => (int) config('security.max_request_bytes', 65536),
        });
        $contentLength = (int) $request->headers->get('Content-Length', '0');

        if ($contentLength > $maxBytes || strlen($request->getContent()) > $maxBytes) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => __('messages.payload_too_large'),
                ], Response::HTTP_REQUEST_ENTITY_TOO_LARGE);
            }

            return response(__('messages.payload_too_large'), Response::HTTP_REQUEST_ENTITY_TOO_LARGE);
        }

        return $next($request);
    }
}
