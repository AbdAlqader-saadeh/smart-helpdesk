<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $ticket = $this->route('ticket');

        return $ticket instanceof Ticket
            && ($this->user()?->can('update', $ticket) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $ticket = $this->route('ticket');

        // Assignment is staff-only and limited to the ticket's organization.
        $assignment = $user?->isStaff() ? [
            'assignee_id' => ['sometimes', 'nullable', 'integer', User::staffExistsRule($ticket->organization_id)],
            'team_id' => ['sometimes', 'nullable', 'integer',
                Rule::exists('teams', 'id')->where('organization_id', $ticket->organization_id)],
        ] : [
            'assignee_id' => ['missing'],
            'team_id' => ['missing'],
        ];

        $protected = [
            'user_id' => ['missing'],
            'role' => ['missing'],
            'embedding' => ['missing'],
            'sentiment' => ['missing'],
            'priority_set_by_agent' => ['missing'],
        ];

        if ($user?->isAdmin()) {
            return array_merge($protected, $assignment, [
                'title' => ['sometimes', 'required', 'string', 'min:3', 'max:255'],
                'description' => ['sometimes', 'required', 'string', 'max:5000'],
                'category' => ['sometimes', 'nullable', 'string', Rule::in(Ticket::CATEGORIES)],
                'suggested_reply' => ['sometimes', 'nullable', 'string', 'max:4000'],
                'status' => ['sometimes', 'required', 'string', Rule::in(Ticket::STATUSES)],
                'priority' => ['sometimes', 'required', 'string', Rule::in(Ticket::PRIORITIES)],
            ]);
        }

        if ($user?->isAgent()) {
            return array_merge($protected, $assignment, [
                'title' => ['missing'],
                'description' => ['missing'],
                'category' => ['missing'],
                'suggested_reply' => ['missing'],
                'status' => ['sometimes', 'required', 'string', Rule::in(Ticket::STATUSES)],
                'priority' => ['sometimes', 'required', 'string', Rule::in(Ticket::PRIORITIES)],
            ]);
        }

        return array_merge($protected, $assignment, [
            'title' => ['sometimes', 'required', 'string', 'min:3', 'max:255'],
            'description' => ['sometimes', 'required', 'string', 'max:5000'],
            'category' => ['sometimes', 'nullable', 'string', Rule::in(Ticket::CATEGORIES)],
            'status' => ['missing'],
            'priority' => ['missing'],
            'suggested_reply' => ['missing'],
        ]);
    }
}
