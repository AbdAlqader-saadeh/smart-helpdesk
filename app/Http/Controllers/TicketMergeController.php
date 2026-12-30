<?php

namespace App\Http\Controllers;

use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Services\TicketMerger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TicketMergeController extends Controller
{
    /** The customer's other tickets, which are the only possible targets. */
    public function candidates(Ticket $ticket): JsonResponse
    {
        Gate::authorize('useStaffTools', $ticket);

        return response()->json([
            'data' => Ticket::query()
                ->where('organization_id', $ticket->organization_id)
                ->where('user_id', $ticket->user_id)
                ->whereKeyNot($ticket->id)
                ->whereNull('merged_into_id')
                ->latest('id')
                ->limit(50)
                ->get(['id', 'title', 'status']),
        ]);
    }

    public function store(Request $request, Ticket $ticket, TicketMerger $merger): TicketResource
    {
        Gate::authorize('useStaffTools', $ticket);

        $data = $request->validate([
            'target_id' => ['required', 'integer', Rule::notIn([$ticket->id]),
                Rule::exists('tickets', 'id')
                    ->where('organization_id', $ticket->organization_id)
                    ->where('user_id', $ticket->user_id)],
        ]);

        $target = Ticket::query()->findOrFail($data['target_id']);
        $merger->merge($ticket, $target);

        return new TicketResource($target->refresh());
    }
}
