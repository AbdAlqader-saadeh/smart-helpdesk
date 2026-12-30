<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A token pasted into an AI client may use MCP and nothing else. Sanctum does not
 * check abilities by itself, so the REST API has to.
 */
class RejectMcpOnlyTokens
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('sanctum');
        abort_if($user?->tokenCan('mcp') && ! $user->tokenCan('*'), Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}
