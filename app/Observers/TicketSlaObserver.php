<?php

namespace App\Observers;

use App\Models\Ticket;
use App\Models\User;
use App\Services\BusinessCalendar;

/**
 * Keeps SLA deadlines in step with the ticket, wherever it is changed from
 * (API, AI triage job, tinker).
 */
class TicketSlaObserver
{
    public function creating(Ticket $ticket): void
    {
        $this->setDeadlines($ticket, now());
        $ticket->closed_at = $ticket->status === 'closed' ? now() : null;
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
            // Data retention counts from here.
            $ticket->closed_at = $ticket->status === 'closed' ? now() : null;
        }
    }

    private function setDeadlines(Ticket $ticket, \DateTimeInterface $from): void
    {
        $targets = config('sla.targets.'.($ticket->priority ?: 'medium'));
        // On "creating" the organization may not be filled in yet.
        $organizationId = $ticket->organization_id ?? User::whereKey($ticket->user_id)->value('organization_id');
        $calendar = app(BusinessCalendar::class);

        $ticket->first_response_due_at = $calendar->addMinutes($organizationId, $from, $targets['response']);
        $ticket->resolution_due_at = $calendar->addMinutes($organizationId, $from, $targets['resolution']);
    }
}
