<?php

namespace App\Http\Middleware;

use App\Models\ScimToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Identifies the company from its SCIM bearer token. */
class AuthenticateScim
{
    public function handle(Request $request, Closure $next): Response
    {
        $plain = (string) $request->bearerToken();
        $token = $plain === '' ? null : ScimToken::where('token_hash', ScimToken::hashToken($plain))->first();

        if (! $token) {
            return response()->json([
                'schemas' => ['urn:ietf:params:scim:api:messages:2.0:Error'],
                'status' => '401',
                'detail' => 'Invalid or missing bearer token.',
            ], Response::HTTP_UNAUTHORIZED, ['Content-Type' => 'application/scim+json']);
        }

        $request->attributes->set('scim_organization_id', (int) $token->organization_id);

        return $next($request);
    }
}
