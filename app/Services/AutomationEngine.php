<?php

namespace App\Services;

use App\Jobs\RunAutomationRulesJob;
use App\Jobs\SendHighPriorityTicketNotificationJob;
use App\Models\AuditLog;
use App\Models\AutomationRule;
use App\Models\Channel;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AutomationEngine
{
    /** True while rules are being applied: their own changes must not trigger rules again. */
    private static bool $running = false;

    /** Queue the rules of a trigger, only when the organization has any. */
    public static function queue(Ticket $ticket, string $trigger): void
    {
        if (self::$running || ! self::rules($ticket, $trigger)->exists()) {
            return;
        }

        RunAutomationRulesJob::dispatch($ticket->id, $trigger)->afterCommit();
    }

    public function run(int $ticketId, string $trigger): void
    {
        self::$running = true;

        try {
            DB::transaction(function () use ($ticketId, $trigger): void {
                $ticket = Ticket::query()->lockForUpdate()->find($ticketId);
                if (! $ticket) {
                    return;
                }

                // Oldest first; a later rule sees what an earlier one changed.
                foreach (self::rules($ticket, $trigger)->orderBy('id')->get() as $rule) {
                    if ($this->matches($rule, $ticket)) {
                        $this->apply($rule, $ticket);
                    }
                }
            });
        } finally {
            self::$running = false;
        }
    }

    private static function rules(Ticket $ticket, string $trigger)
    {
        return AutomationRule::query()
            ->where('organization_id', $ticket->organization_id)
            ->where('trigger', $trigger)
            ->where('is_active', true);
    }

    private function matches(AutomationRule $rule, Ticket $ticket): bool
    {
        foreach ($rule->conditions as $condition) {
            $field = $condition['field'];
            $actual = $field === 'channel'
                ? ($ticket->channel_id ? Channel::whereKey($ticket->channel_id)->value('type') : 'web')
                : $ticket->getAttribute($field);
            $actual = Str::lower((string) $actual);
            $expected = Str::lower((string) $condition['value']);

            $holds = match ($condition['operator']) {
                'contains' => str_contains($actual, $expected),
                'is_not' => $actual !== $expected,
                default => $actual === $expected,
            };

            if (! $holds) {
                return false;
            }
        }

        return true;
    }

    private function apply(AutomationRule $rule, Ticket $ticket): void
    {
        $previousPriority = $ticket->priority;
        $noteAdded = false;

        foreach ($rule->actions as $action) {
            $value = $action['value'];

            // Teams and agents are checked again: they may have left since the rule was saved.
            match ($action['type']) {
                'set_priority' => $ticket->priority === $value
                    ?: $ticket->forceFill(['priority' => $value, 'priority_set_by_agent' => true]),
                'set_status' => $ticket->forceFill(['status' => $value]),
                'assign_team' => Team::where('organization_id', $ticket->organization_id)->whereKey($value)->exists()
                    && $ticket->forceFill(['team_id' => (int) $value]),
                'assign_agent' => User::query()->staffOf($ticket->organization_id)->whereKey($value)->exists()
                    && $ticket->forceFill(['assignee_id' => (int) $value]),
                'add_note' => $noteAdded = $this->addNote($rule, $ticket, $value) || $noteAdded,
                default => null,
            };
        }

        $changes = [];
        foreach (['priority', 'status', 'team_id', 'assignee_id'] as $field) {
            if ($ticket->isDirty($field)) {
                $changes[$field] = ['from' => $ticket->getOriginal($field), 'to' => $ticket->getAttribute($field)];
            }
        }
        if ($noteAdded) {
            $changes['body'] = 'changed';
        }

        if ($changes === []) {
            return;
        }

        $ticket->save();
        AuditLog::record('automation_rule.applied', $rule, ['name' => $rule->name] + $changes, $ticket);

        $alerting = ['high', 'urgent'];
        if (in_array($ticket->priority, $alerting, true) && ! in_array($previousPriority, $alerting, true)) {
            SendHighPriorityTicketNotificationJob::dispatch($ticket)->afterCommit();
        }
    }

    private function addNote(AutomationRule $rule, Ticket $ticket, string $body): bool
    {
        $staff = User::query()->staffOf($ticket->organization_id);
        $authorId = (clone $staff)->whereKey($rule->created_by)->value('id')
            ?? $staff->where('role', User::ROLE_ADMIN)->value('id');

        if (! $authorId) {
            return false;
        }

        (new TicketReply(['body' => $body]))->forceFill([
            'ticket_id' => $ticket->id,
            'user_id' => $authorId,
            'is_internal' => true,
        ])->save();

        return true;
    }
}
