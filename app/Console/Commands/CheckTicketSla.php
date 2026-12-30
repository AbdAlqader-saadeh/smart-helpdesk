<?php

namespace App\Console\Commands;

use App\Jobs\SendHighPriorityTicketNotificationJob;
use App\Models\AuditLog;
use App\Models\Ticket;
use Illuminate\Console\Command;

class CheckTicketSla extends Command
{
    protected $signature = 'tickets:check-sla';

    protected $description = 'Mark missed SLA deadlines and escalate overdue tickets';

    public function handle(): int
    {
        $now = now();

        Ticket::query()
            ->whereNull('response_breached_at')
            ->whereNull('first_responded_at')
            ->whereNull('resolved_at')
            ->where('first_response_due_at', '<', $now)
            ->eachById(function (Ticket $ticket) use ($now): void {
                $ticket->forceFill(['response_breached_at' => $now])->saveQuietly();
                AuditLog::record('ticket.response_breached', $ticket);
                $this->notifyStaff($ticket);
            });

        Ticket::query()
            ->whereNull('resolution_breached_at')
            ->whereNull('resolved_at')
            ->where('resolution_due_at', '<', $now)
            ->eachById(function (Ticket $ticket) use ($now): void {
                $attributes = ['resolution_breached_at' => $now];

                if (! $ticket->priority_set_by_agent) {
                    $attributes['priority'] = Ticket::raisePriority($ticket->priority);
                }

                // Quietly: escalating must not push the missed deadline into the future.
                $before = $ticket->priority;
                $ticket->forceFill($attributes)->saveQuietly();
                AuditLog::record('ticket.resolution_breached', $ticket, $before === $ticket->priority
                    ? []
                    : ['priority' => ['from' => $before, 'to' => $ticket->priority]]);
                $this->notifyStaff($ticket);
            });

        return self::SUCCESS;
    }

    private function notifyStaff(Ticket $ticket): void
    {
        if (in_array($ticket->priority, ['high', 'urgent'], true)) {
            SendHighPriorityTicketNotificationJob::dispatch($ticket);
        }
    }
}
