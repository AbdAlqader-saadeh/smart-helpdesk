<?php

namespace App\Observers;

use App\Models\Ticket;
use App\Models\TicketReply;
use App\Services\AutomationEngine;
use Illuminate\Database\Eloquent\Model;

/**
 * Starts automation rules. "ticket_created" is not here: AnalyzeTicketJob queues it
 * after AI triage, so rules can read the category and sentiment.
 */
class AutomationObserver
{
    public function created(Model $model): void
    {
        if ($model instanceof TicketReply && ! $model->is_internal && $model->user?->isCustomer()) {
            $ticket = Ticket::find($model->ticket_id);
            if ($ticket) {
                AutomationEngine::queue($ticket, 'customer_replied');
            }
        }
    }

    public function updated(Model $model): void
    {
        // A sentiment change is AI triage, not an edit of the ticket.
        if ($model instanceof Ticket && ! $model->wasChanged('sentiment')
            && $model->wasChanged(['title', 'description', 'category', 'status', 'priority', 'assignee_id', 'team_id'])) {
            AutomationEngine::queue($model, 'ticket_updated');
        }
    }
}
