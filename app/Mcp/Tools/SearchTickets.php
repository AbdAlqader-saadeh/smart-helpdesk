<?php

namespace App\Mcp\Tools;

use App\Models\Ticket;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Search the tickets of your company. Returns up to 20, newest first.')]
#[IsReadOnly]
class SearchTickets extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(Ticket::STATUSES)],
        ]);

        $tickets = Ticket::query()->visibleTo($request->user())
            ->when($data['search'] ?? null, fn ($query, $term) => $query->search($term))
            ->when($data['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest('id')->limit(20)
            ->get(['id', 'title', 'status', 'priority', 'category']);

        return Response::json($tickets->toArray());
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Words from the title or description, or a ticket number.'),
            'status' => $schema->string()->enum(Ticket::STATUSES),
        ];
    }
}
