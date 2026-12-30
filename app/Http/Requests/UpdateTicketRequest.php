<?php

namespace App\Http\Requests;

use App\Models\Ticket;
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
        $protected = [
            'user_id' => ['missing'],
            'role' => ['missing'],
            'embedding' => ['missing'],
            'sentiment' => ['missing'],
            'priority_set_by_agent' => ['missing'],
        ];

        if ($user?->isAdmin()) {
            return array_merge($protected, [
                'title' => ['sometimes', 'required', 'string', 'min:3', 'max:255'],
                'description' => ['sometimes', 'required', 'string', 'max:5000'],
                'category' => ['sometimes', 'nullable', 'string', 'max:100'],
                'suggested_reply' => ['sometimes', 'nullable', 'string', 'max:4000'],
                'status' => ['sometimes', 'required', 'string', Rule::in(Ticket::STATUSES)],
                'priority' => ['sometimes', 'required', 'string', Rule::in(Ticket::PRIORITIES)],
            ]);
        }

        if ($user?->isAgent()) {
            return array_merge($protected, [
                'title' => ['missing'],
                'description' => ['missing'],
                'category' => ['missing'],
                'suggested_reply' => ['missing'],
                'status' => ['sometimes', 'required', 'string', Rule::in(Ticket::STATUSES)],
                'priority' => ['sometimes', 'required', 'string', Rule::in(Ticket::PRIORITIES)],
            ]);
        }

        return array_merge($protected, [
            'title' => ['sometimes', 'required', 'string', 'min:3', 'max:255'],
            'description' => ['sometimes', 'required', 'string', 'max:5000'],
            'category' => ['sometimes', 'nullable', 'string', 'max:100'],
            'status' => ['missing'],
            'priority' => ['missing'],
            'suggested_reply' => ['missing'],
        ]);
    }
}
