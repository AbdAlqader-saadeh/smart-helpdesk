<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use App\Models\TicketReply;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTicketReplyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $ticket = $this->route('ticket');
        $user = $this->user();

        if (! $ticket instanceof Ticket || $user === null) {
            return false;
        }

        return $user->can('create', [TicketReply::class, $ticket]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:1', 'max:4000'],
            'is_internal' => $this->user()->isStaff() ? ['sometimes', 'boolean'] : ['missing'],
            'ticket_id' => ['missing'],
            'user_id' => ['missing'],
        ];
    }
}
