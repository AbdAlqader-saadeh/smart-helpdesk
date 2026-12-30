<?php

namespace App\Http\Controllers;

use App\Models\AiAction;
use App\Models\AiRun;
use App\Models\AuditLog;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Services\TicketAgent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class TicketAgentController extends Controller
{
    /** The latest run with its proposals. */
    public function show(Ticket $ticket): JsonResponse
    {
        Gate::authorize('useAgent', $ticket);

        return response()->json([
            'data' => AiRun::where('ticket_id', $ticket->id)->latest('id')->with('actions')->first(),
        ]);
    }

    public function store(Request $request, Ticket $ticket, TicketAgent $agent): JsonResponse
    {
        Gate::authorize('useAgent', $ticket);

        try {
            $run = $agent->run($ticket, $request->user());
        } catch (RuntimeException $exception) {
            report($exception);

            return response()->json(['message' => __('messages.agent_unavailable')], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return response()->json(['data' => $run], Response::HTTP_CREATED);
    }

    /** Carry out one proposal in the approver's name. The text of a reply may be edited first. */
    public function approve(Request $request, Ticket $ticket, int $action): JsonResponse
    {
        Gate::authorize('useAgent', $ticket);
        $proposal = AiAction::where('ticket_id', $ticket->id)->findOrFail($action);

        $arguments = $proposal->arguments;
        if (isset($arguments['body']) && $request->filled('body')) {
            $arguments['body'] = $request->input('body');
        }
        // Checked again: the text may be edited, and a team may have been deleted since.
        $arguments = Validator::make($arguments, TicketAgent::rules($proposal->type, $ticket->organization_id))->validate();

        DB::transaction(function () use ($request, $ticket, $proposal, $arguments): void {
            $this->claim($request, $proposal, 'approved', ['arguments' => json_encode($arguments, JSON_UNESCAPED_UNICODE)]);

            match ($proposal->type) {
                'send_reply', 'add_internal_note' => (new TicketReply(['body' => trim($arguments['body'])]))->forceFill([
                    'ticket_id' => $ticket->id,
                    'user_id' => $request->user()->id,
                    'is_internal' => $proposal->type === 'add_internal_note',
                ])->save(),
                'set_priority' => $ticket->forceFill(['priority' => $arguments['priority'], 'priority_set_by_agent' => true])->save(),
                'set_status' => $ticket->forceFill(['status' => $arguments['status']])->save(),
                'assign_team' => $ticket->forceFill(['team_id' => $arguments['team_id']])->save(),
            };

            AuditLog::record('ai_action.approved', $proposal, ['type' => $proposal->type], $ticket);
        });

        return response()->json(['data' => $proposal->refresh()]);
    }

    public function reject(Request $request, Ticket $ticket, int $action): JsonResponse
    {
        Gate::authorize('useAgent', $ticket);
        $proposal = AiAction::where('ticket_id', $ticket->id)->findOrFail($action);
        $this->claim($request, $proposal, 'rejected');

        return response()->json(['data' => $proposal->refresh()]);
    }

    /** A proposal is decided once, even if two people click at the same moment. */
    private function claim(Request $request, AiAction $proposal, string $status, array $extra = []): void
    {
        $claimed = AiAction::whereKey($proposal->id)->where('status', 'pending')->update($extra + [
            'status' => $status,
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
        ]);

        abort_if($claimed !== 1, Response::HTTP_CONFLICT, __('messages.action_already_decided'));
    }
}
