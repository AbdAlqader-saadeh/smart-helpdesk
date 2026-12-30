<?php

namespace App\Observers;

use App\Jobs\SendChannelReplyJob;
use App\Models\Ticket;
use App\Models\TicketReply;

class ChannelReplyObserver
{
    public function created(TicketReply $reply): void
    {
        // A chat or email customer writing back after an automatic answer wants a person.
        if (! $reply->is_internal && ! $reply->is_automated && $reply->user?->isCustomer()) {
            Ticket::whereKey($reply->ticket_id)->whereNotNull('channel_id')->whereNotNull('auto_replied_at')
                ->whereNull('auto_reply_outcome')->update(['auto_reply_outcome' => 'human']);
        }

        // Automatic answers reach channel customers the same way staff replies do.
        if (! $reply->is_internal && ($reply->is_automated || $reply->user?->isStaff())
            && Ticket::whereKey($reply->ticket_id)->whereNotNull('channel_id')->exists()) {
            SendChannelReplyJob::dispatch($reply->id)->afterCommit();
        }
    }
}
