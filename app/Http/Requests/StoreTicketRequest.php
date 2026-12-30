<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use App\Support\TicketFields;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Ticket::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'category' => ['sometimes', 'nullable', 'string', Rule::in(Ticket::CATEGORIES)],
            'user_id' => ['missing'],
            'role' => ['missing'],
            'embedding' => ['missing'],
            'sentiment' => ['missing'],
            'priority_set_by_agent' => ['missing'],
        ];

        if ($this->user()?->isAdmin()) {
            $rules['status'] = ['sometimes', 'required', 'string', Rule::in(Ticket::STATUSES)];
            $rules['priority'] = ['sometimes', 'required', 'string', Rule::in(Ticket::PRIORITIES)];
            $rules['suggested_reply'] = ['sometimes', 'nullable', 'string', 'max:4000'];
        } else {
            $rules['status'] = ['missing'];
            $rules['priority'] = ['missing'];
            $rules['suggested_reply'] = ['missing'];
        }

        return $rules + TicketFields::rules($this->user(), true);
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return TicketFields::attributes($this->user());
    }
}
