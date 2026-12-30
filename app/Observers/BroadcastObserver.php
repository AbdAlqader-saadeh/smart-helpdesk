<?php

namespace App\Observers;

use App\Events\TicketActivity;
use App\Models\Ticket;
use App\Models\TicketReply;
use Illuminate\Database\Eloquent\Model;

class BroadcastObserver
{
    public function created(Model $model): void
    {
        if ($model instanceof Ticket) {
            TicketActivity::dispatch($model->id, (int) $model->organization_id);

            return;
        }

        if ($model instanceof TicketReply) {
            $organizationId = Ticket::whereKey($model->ticket_id)->value('organization_id');
            if ($organizationId) {
                TicketActivity::dispatch((int) $model->ticket_id, (int) $organizationId, (bool) $model->is_internal);
            }
        }
    }

    public function updated(Model $model): void
    {
        if ($model instanceof Ticket && $model->wasChanged(['status', 'priority', 'category', 'assignee_id', 'team_id', 'sentiment'])) {
            TicketActivity::dispatch($model->id, (int) $model->organization_id);
        }
    }
}
