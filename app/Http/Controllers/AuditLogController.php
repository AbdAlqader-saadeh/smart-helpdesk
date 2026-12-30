<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    /** The whole organization's log, for admins. */
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        return response()->json(
            AuditLog::query()
                ->where('organization_id', $request->user()->organization_id)
                ->with('user:id,name')
                ->latest('id')
                ->paginate(30)
        );
    }

    /** One ticket's timeline, for staff. */
    public function ticket(Request $request, Ticket $ticket): JsonResponse
    {
        abort_unless($request->user()->isStaff(), 403);

        return response()->json([
            'data' => AuditLog::query()
                ->where('organization_id', $ticket->organization_id)
                ->where('ticket_id', $ticket->id)
                ->with('user:id,name')
                ->latest('id')
                ->limit(50)
                ->get(),
        ]);
    }
}
