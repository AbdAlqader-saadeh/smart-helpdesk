<?php

namespace App\Observers;

use App\Jobs\ScoreConversationJob;
use App\Models\Ticket;

/** Queues a quality score when a ticket is resolved, wherever that happens. */
class QualityScoreObserver
{
    public function updated(Ticket $ticket): void
    {
        if ($ticket->wasChanged('status') && $ticket->status === 'resolved' && $ticket->organization->quality_scoring_enabled) {
            ScoreConversationJob::dispatch($ticket->id)->afterCommit();
        }
    }
}
