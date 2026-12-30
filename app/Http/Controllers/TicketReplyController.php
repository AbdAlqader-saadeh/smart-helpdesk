<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTicketReplyRequest;
use App\Http\Resources\TicketReplyResource;
use App\Models\Ticket;
use App\Models\TicketReply;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class TicketReplyController extends Controller
{
    /**
     * List replies for a ticket in chronological order.
     */
    public function index(Ticket $ticket): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', [TicketReply::class, $ticket]);

        $replies = $ticket->replies()
            ->with('user:id,name,role')
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate(50);

        return TicketReplyResource::collection($replies);
    }

    /**
     * Store a new reply on a ticket and invalidate any cached summary.
     */
    public function store(StoreTicketReplyRequest $request, Ticket $ticket): JsonResponse
    {
        $reply = new TicketReply([
            'body' => trim($request->validated('body')),
        ]);

        $reply->forceFill([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
        ])->save();

        $reply->load('user:id,name,role');

        return (new TicketReplyResource($reply))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Remove a reply from a ticket (admin only).
     */
    public function destroy(Ticket $ticket, TicketReply $reply): Response
    {
        Gate::authorize('delete', $reply);

        $reply->delete();

        return response()->noContent();
    }
}
