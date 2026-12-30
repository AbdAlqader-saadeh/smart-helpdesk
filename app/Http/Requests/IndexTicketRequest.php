<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Ticket::class) ?? false;
    }

    public function rules(): array
    {
        $staffOnly = fn (array $rules): array => $this->user()->isStaff() ? $rules : ['missing'];

        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(Ticket::STATUSES)],
            'priority' => ['nullable', Rule::in(Ticket::PRIORITIES)],
            'assignee' => $staffOnly(['nullable', 'regex:/^(me|none|\d+)$/']),
            'team_id' => $staffOnly(['nullable', 'integer']),
            'overdue' => $staffOnly(['nullable', 'boolean']),
            'tag' => $staffOnly(['nullable', 'integer']),
            'sort' => ['nullable', Rule::in(['newest', 'oldest', 'updated'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
