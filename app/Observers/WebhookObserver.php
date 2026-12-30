<?php

namespace App\Observers;

use App\Jobs\DeliverWebhookJob;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\Webhook;
use Illuminate\Database\Eloquent\Model;

/** Tells other systems about ticket activity. Internal data is never included. */
class WebhookObserver
{
    public function created(Model $model): void
    {
        if ($model instanceof Ticket) {
            $this->send('ticket.created', $model);
        } elseif ($model instanceof TicketReply && ! $model->is_internal) {
            $ticket = Ticket::find($model->ticket_id);
            if ($ticket) {
                $this->send('ticket.replied', $ticket, ['reply' => ['id' => $model->id, 'body' => $model->body]]);
            }
        }
    }

    public function updated(Model $model): void
    {
        if ($model instanceof Ticket && $model->wasChanged(['status', 'priority', 'assignee_id'])) {
            $this->send('ticket.updated', $model);
        }
    }

    private function send(string $event, Ticket $ticket, array $extra = []): void
    {
        $webhooks = Webhook::where('organization_id', $ticket->organization_id)->get()
            ->filter(fn (Webhook $webhook): bool => in_array($event, $webhook->events, true));

        foreach ($webhooks as $webhook) {
            DeliverWebhookJob::dispatch($webhook->id, $extra + [
                'event' => $event,
                'ticket' => [
                    'id' => $ticket->id,
                    'title' => $ticket->title,
                    'status' => $ticket->status,
                    'priority' => $ticket->priority,
                    'category' => $ticket->category,
                ],
            ])->afterCommit();
        }
    }
}
