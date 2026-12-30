<?php

namespace App\Http\Controllers\Scim;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ScimToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** Admin settings: issue or revoke the company's SCIM token. */
class TokenController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $token = $this->current($request);

        return response()->json(['connected' => $token !== null, 'url' => url('/api/scim/v2')]);
    }

    /** The new token is shown once; the previous one stops working. */
    public function store(Request $request): JsonResponse
    {
        $token = $this->current($request) ?? new ScimToken;
        $request->validate(['password' => ['required', 'string', 'current_password:sanctum']]);

        $plain = 'scim_'.Str::random(48);
        $token->forceFill([
            'organization_id' => $request->user()->organization_id,
            'token_hash' => ScimToken::hashToken($plain),
        ])->save();
        AuditLog::record('scim.token_created', $token);

        return response()->json(['url' => url('/api/scim/v2'), 'token' => $plain], Response::HTTP_CREATED);
    }

    public function destroy(Request $request): Response
    {
        if ($token = $this->current($request)) {
            AuditLog::record('scim.token_revoked', $token);
            $token->delete();
        }

        return response()->noContent();
    }

    private function current(Request $request): ?ScimToken
    {
        abort_unless($request->user()->isAdmin(), Response::HTTP_FORBIDDEN);

        return ScimToken::where('organization_id', $request->user()->organization_id)->first();
    }
}
