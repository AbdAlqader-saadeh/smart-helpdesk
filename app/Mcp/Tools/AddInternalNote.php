<?php

namespace App\Mcp\Tools;

use App\Models\Ticket;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

/** The only write: a note customers never see. Nothing here can reach a customer. */
#[Description('Add a staff-only note to a ticket. The customer cannot see it.')]
class AddInternalNote extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'ticket_id' => ['required', 'integer'],
            'body' => ['required', 'string', 'max:4000'],
        ]);
        $ticket = Ticket::query()->visibleTo($request->user())->find($data['ticket_id']);

        if (! $ticket) {
            return Response::error('Ticket not found.');
        }

        $ticket->replies()->forceCreate(['user_id' => $request->user()->id, 'body' => $data['body'], 'is_internal' => true]);

        return Response::text("Note added to ticket #{$ticket->id}.");
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'ticket_id' => $schema->integer()->required(),
            'body' => $schema->string()->required(),
        ];
    }
}
