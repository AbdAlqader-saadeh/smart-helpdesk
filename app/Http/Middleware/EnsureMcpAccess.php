<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Staff only, with a token allowed to use MCP. */
class EnsureMcpAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user?->isStaff() && $user->tokenCan('mcp'), Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}
