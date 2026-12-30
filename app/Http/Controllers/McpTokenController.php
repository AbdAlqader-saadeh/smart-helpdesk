<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class McpTokenController extends Controller
{
    private const NAME = 'mcp';

    private const DAYS_VALID = 30;

    /** Issue a token for an AI client. The previous one stops working. */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isStaff(), Response::HTTP_FORBIDDEN);
        $request->validate(['password' => ['required', 'string', 'current_password:sanctum']]);

        $user->tokens()->where('name', self::NAME)->delete();
        $expires = now()->addDays(self::DAYS_VALID);
        $token = $user->createToken(self::NAME, ['mcp'], $expires)->plainTextToken;
        AuditLog::record('user.mcp_token_created', $user);

        return response()->json(['url' => url('/mcp'), 'token' => $token, 'expires_at' => $expires->toIso8601String()], Response::HTTP_CREATED);
    }

    public function destroy(Request $request): Response
    {
        $request->user()->tokens()->where('name', self::NAME)->delete();

        return response()->noContent();
    }
}
