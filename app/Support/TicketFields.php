<?php

namespace App\Support;

use App\Models\Ticket;
use App\Models\TicketField;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Custom ticket fields: who sees them, how they are validated and stored. */
class TicketFields
{
    /**
     * The fields of the user's organization. Customers never get staff-only ones.
     *
     * @return Collection<int, TicketField>
     */
    public static function visibleTo(User $user): Collection
    {
        return TicketField::query()
            ->where('organization_id', $user->organization_id)
            ->when(! $user->isStaff(), fn ($q) => $q->where('is_staff_only', false))
            ->orderBy('id')
            ->get();
    }

    /**
     * Validation rules for `custom_fields`, keyed by field ID. A hidden or foreign
     * field ID is refused. On update only the fields that are sent are checked.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function rules(User $user, bool $creating): array
    {
        $fields = self::visibleTo($user);
        $keys = $fields->pluck('id')->implode(',');
        $rules = ['custom_fields' => ['sometimes', $keys === '' ? 'prohibited' : "array:{$keys}"]];

        foreach ($fields as $field) {
            $presence = match (true) {
                ! $field->is_required => ['nullable'],
                $creating => ['required'],
                default => ['sometimes', 'required'],
            };

            $rules["custom_fields.{$field->id}"] = [...$presence, ...match ($field->type) {
                'number' => ['numeric', 'between:-1000000000,1000000000'],
                'select' => ['string', Rule::in($field->options ?? [])],
                'checkbox' => $field->is_required ? ['accepted'] : ['boolean'],
                default => ['string', 'max:1000'],
            }];
        }

        return $rules;
    }

    /**
     * Readable names for error messages.
     *
     * @return array<string, string>
     */
    public static function attributes(User $user): array
    {
        return self::visibleTo($user)->mapWithKeys(fn (TicketField $f): array => ["custom_fields.{$f->id}" => $f->label])->all();
    }

    /**
     * Store validated values; an empty one removes what was there.
     *
     * @param  array<int|string, mixed>  $values
     */
    public static function save(Ticket $ticket, array $values): void
    {
        $types = TicketField::query()->where('organization_id', $ticket->organization_id)->pluck('type', 'id');

        foreach ($values as $id => $value) {
            if (! isset($types[$id])) {
                continue;
            }

            $key = ['ticket_id' => $ticket->id, 'ticket_field_id' => (int) $id];

            if ($types[$id] === 'checkbox') {
                $value = filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
            }

            if ($value === null || $value === '') {
                DB::table('ticket_field_values')->where($key)->delete();
            } else {
                DB::table('ticket_field_values')->updateOrInsert($key, ['value' => (string) $value, 'updated_at' => now()]);
            }
        }
    }

    /**
     * The fields this user may see, each with the ticket's value.
     *
     * @return list<array<string, mixed>>
     */
    public static function for(Ticket $ticket, User $user): array
    {
        $values = DB::table('ticket_field_values')->where('ticket_id', $ticket->id)->pluck('value', 'ticket_field_id');

        return self::visibleTo($user)->map(fn (TicketField $field): array => [
            ...$field->only('id', 'label', 'type', 'options', 'is_required', 'is_staff_only'),
            'value' => $values[$field->id] ?? null,
        ])->values()->all();
    }
}
