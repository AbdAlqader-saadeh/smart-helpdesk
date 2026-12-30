<?php

namespace App\Http\Requests;

use App\Models\AutomationRule;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AutomationRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'string', 'max:100'],
            'trigger' => [$required, Rule::in(AutomationRule::TRIGGERS)],
            'is_active' => ['sometimes', 'boolean'],
            'conditions' => [$this->isMethod('post') ? 'present' : 'sometimes', 'array', 'max:10'],
            'conditions.*.field' => ['required', Rule::in(AutomationRule::FIELDS)],
            'conditions.*.operator' => ['required', Rule::in(['is', 'is_not', 'contains'])],
            'conditions.*.value' => ['required', 'string', 'max:200'],
            'actions' => [$required, 'array', 'min:1', 'max:10'],
            'actions.*.type' => ['required', Rule::in(AutomationRule::ACTIONS)],
            'actions.*.value' => ['required'],
        ];
    }

    /** Each value must fit its field or action, and teams/agents must be the organization's own. */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $organizationId = $this->user()->organization_id;

            foreach ((array) $this->input('conditions') as $index => $condition) {
                $text = in_array($condition['field'], AutomationRule::TEXT_FIELDS, true);
                $allowed = match ($condition['field']) {
                    'priority' => Ticket::PRIORITIES,
                    'status' => Ticket::STATUSES,
                    'sentiment' => Ticket::SENTIMENTS,
                    'channel' => AutomationRule::CHANNELS,
                    default => null,
                };

                if ($text !== ($condition['operator'] === 'contains') || ($allowed && ! in_array($condition['value'], $allowed, true))) {
                    $validator->errors()->add("conditions.{$index}.value", __('messages.automation_invalid_condition'));
                }
            }

            foreach ((array) $this->input('actions') as $index => $action) {
                $value = $action['value'];
                $valid = is_scalar($value) && match ($action['type']) {
                    'set_priority' => in_array($value, Ticket::PRIORITIES, true),
                    'set_status' => in_array($value, Ticket::STATUSES, true),
                    'assign_team' => ctype_digit((string) $value)
                        && Team::where('organization_id', $organizationId)->whereKey($value)->exists(),
                    'assign_agent' => ctype_digit((string) $value)
                        && User::query()->staffOf($organizationId)->whereKey($value)->exists(),
                    'add_note' => is_string($value) && mb_strlen($value) <= 4000,
                };

                if (! $valid) {
                    $validator->errors()->add("actions.{$index}.value", __('messages.automation_invalid_action'));
                }
            }
        }];
    }
}
