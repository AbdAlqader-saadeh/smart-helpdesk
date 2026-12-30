<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\RetentionPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Admin only. */
class RetentionController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        return response()->json(['data' => [
            'closed_ticket_days' => RetentionPolicy::where('organization_id', $request->user()->organization_id)
                ->first()?->closed_ticket_days,
        ]]);
    }

    public function update(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate([
            'closed_ticket_days' => ['present', 'nullable', 'integer', 'min:1', 'max:3650'],
        ]);

        $policy = RetentionPolicy::where('organization_id', $request->user()->organization_id)->first()
            ?? (new RetentionPolicy)->forceFill(['organization_id' => $request->user()->organization_id]);
        $days = $data['closed_ticket_days'] === null ? null : (int) $data['closed_ticket_days'];
        $previous = $policy->closed_ticket_days;
        $policy->forceFill(['closed_ticket_days' => $days])->save();
        AuditLog::record('retention.updated', $policy, ['retention_days' => ['from' => $previous, 'to' => $days]]);

        return response()->json(['data' => ['closed_ticket_days' => $days]]);
    }
}
