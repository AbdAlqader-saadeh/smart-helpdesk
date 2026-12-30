<?php

namespace App\Observers;

use App\Models\Ticket;
use Carbon\CarbonImmutable;

/**
 * Keeps SLA deadlines in step with the ticket, wherever it is changed from
 * (API, AI triage job, tinker).
 */
class TicketSlaObserver
{
    public function creating(Ticket $ticket): void
    {
        $this->setDeadlines($ticket, now());
    }

    public function updating(Ticket $ticket): void
    {
        // Tickets created before SLA existed have no deadlines and stay that way.
        if ($ticket->isDirty('priority') && $ticket->first_response_due_at !== null) {
            $this->setDeadlines($ticket, $ticket->created_at);
        }

        if ($ticket->isDirty('status')) {
            $done = in_array($ticket->status, ['resolved', 'closed'], true);
            $ticket->resolved_at = $done ? ($ticket->resolved_at ?? now()) : null;
        }
    }

    private function setDeadlines(Ticket $ticket, \DateTimeInterface $from): void
    {
        $targets = config('sla.targets.'.($ticket->priority ?: 'medium'));
        $start = CarbonImmutable::instance($from);

        $ticket->first_response_due_at = $start->addMinutes($targets['response']);
        $ticket->resolution_due_at = $start->addMinutes($targets['resolution']);
    }
}
