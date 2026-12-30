<?php

namespace App\Observers;

use App\Jobs\SendChannelReplyJob;
use App\Models\Ticket;
use App\Models\TicketReply;

class ChannelReplyObserver
{
    public function created(TicketReply $reply): void
    {
        if (! $reply->is_internal && $reply->user?->isStaff()
            && Ticket::whereKey($reply->ticket_id)->whereNotNull('channel_id')->exists()) {
            SendChannelReplyJob::dispatch($reply->id)->afterCommit();
        }
    }
}
