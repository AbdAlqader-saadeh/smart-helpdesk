<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Ticket;
use App\Models\TicketField;
use App\Support\TicketFields;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TicketFieldController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => TicketFields::visibleTo($request->user())
            ->map->only('id', 'label', 'type', 'options', 'is_required', 'is_staff_only')->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $organizationId = $this->adminOrganization($request);
        abort_if(TicketField::where('organization_id', $organizationId)->count() >= TicketField::MAX_PER_ORGANIZATION, Response::HTTP_UNPROCESSABLE_ENTITY);

        $type = $request->validate(['type' => ['required', Rule::in(TicketField::TYPES)]])['type'];
        $field = new TicketField($this->validateField($request, $organizationId, $type) + ['type' => $type]);
        $field->forceFill(['organization_id' => $organizationId])->save();
        AuditLog::record('ticket_field.created', $field);

        return response()->json(['data' => $field], Response::HTTP_CREATED);
    }

    /** The type is fixed once created, so stored values keep their meaning. */
    public function update(Request $request, TicketField $field): JsonResponse
    {
        $organizationId = $this->adminOrganization($request);
        $field->update($this->validateField($request, $organizationId, $field->type, $field->id));
        AuditLog::record('ticket_field.updated', $field);

        return response()->json(['data' => $field]);
    }

    public function destroy(Request $request, TicketField $field): Response
    {
        $this->adminOrganization($request);
        AuditLog::record('ticket_field.deleted', $field);
        $field->delete();

        return response()->noContent();
    }

    public function values(Request $request, Ticket $ticket): JsonResponse
    {
        Gate::authorize('view', $ticket);

        return response()->json(['data' => TicketFields::for($ticket, $request->user())]);
    }

    public function updateValues(Request $request, Ticket $ticket): JsonResponse
    {
        Gate::authorize('update', $ticket);

        $data = $request->validate(
            TicketFields::rules($request->user(), false),
            [],
            TicketFields::attributes($request->user()),
        );
        TicketFields::save($ticket, $data['custom_fields'] ?? []);

        return response()->json(['data' => TicketFields::for($ticket, $request->user())]);
    }

    private function adminOrganization(Request $request): int
    {
        abort_unless($request->user()->isAdmin(), Response::HTTP_FORBIDDEN);

        return (int) $request->user()->organization_id;
    }

    /** @return array<string, mixed> */
    private function validateField(Request $request, int $organizationId, string $type, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:60', Rule::unique('ticket_fields', 'label')->where('organization_id', $organizationId)->ignore($ignoreId)],
            'options' => $type === 'select' ? ['required', 'array', 'min:1', 'max:30'] : ['prohibited'],
            'options.*' => ['required', 'string', 'max:100', 'distinct'],
            'is_required' => ['sometimes', 'boolean'],
            'is_staff_only' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['options'])) {
            $data['options'] = array_values($data['options']);
        }

        return $data;
    }
}
