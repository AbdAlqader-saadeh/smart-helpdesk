<?php

namespace App\Mcp\Tools;

use App\Models\Ticket;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('One ticket with its conversation.')]
#[IsReadOnly]
class GetTicket extends Tool
{
    public function handle(Request $request): Response
    {
        $id = $request->validate(['ticket_id' => ['required', 'integer']])['ticket_id'];
        // visibleTo keeps another company's ticket indistinguishable from a missing one.
        $ticket = Ticket::query()->visibleTo($request->user())->find($id);

        if (! $ticket) {
            return Response::error('Ticket not found.');
        }

        return Response::json($ticket->only('id', 'title', 'description', 'status', 'priority', 'category') + [
            'replies' => $ticket->replies()->with('user:id,role')->latest('id')->limit(30)->get()->reverse()
                ->map(fn ($reply): array => [
                    'from' => $reply->user?->role,
                    'internal' => $reply->is_internal,
                    'text' => $reply->body,
                ])->values()->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return ['ticket_id' => $schema->integer()->required()];
    }
}
