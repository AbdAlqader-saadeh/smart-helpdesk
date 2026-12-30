<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketReply;
use Illuminate\Database\Eloquent\Model;

class AuditObserver
{
    public function created(Model $model): void
    {
        $this->write('created', $model);
    }

    public function updated(Model $model): void
    {
        $changes = AuditLog::diff($model);

        if ($changes !== []) {
            $this->write('updated', $model, $changes);
        }
    }

    public function deleted(Model $model): void
    {
        $this->write('deleted', $model);
    }

    private function write(string $event, Model $model, array $changes = []): void
    {
        $type = str(class_basename($model))->snake();
        $ticket = $model instanceof TicketReply || $model instanceof TicketAttachment
            ? Ticket::query()->find($model->ticket_id)
            : null;

        AuditLog::record("{$type}.{$event}", $model, $changes, $ticket);
    }
}
