<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketReply;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Moves the conversation of a duplicate ticket onto another one of the same customer.
 */
class TicketMerger
{
    public function merge(Ticket $source, Ticket $target): void
    {
        $oldFiles = DB::transaction(function () use ($source, $target): array {
            // Lock in ID order so two opposite merges cannot both pass the check.
            $locked = Ticket::query()->whereKey([$source->id, $target->id])->orderBy('id')->lockForUpdate()->get();
            abort_if($locked->whereNotNull('merged_into_id')->isNotEmpty(), 422, __('messages.merge_already_merged'));

            // Bulk updates on purpose: moving a reply must not send it to the customer again.
            TicketReply::query()->where('ticket_id', $source->id)->toBase()->update(['ticket_id' => $target->id]);

            // Files are copied: deleting the source ticket removes its directory.
            $oldFiles = [];
            foreach (TicketAttachment::query()->where('ticket_id', $source->id)->get() as $attachment) {
                $path = "attachments/{$target->id}/".basename($attachment->path);
                Storage::disk('local')->copy($attachment->path, $path);
                $oldFiles[] = $attachment->path;
                TicketAttachment::query()->whereKey($attachment->id)->toBase()->update(['ticket_id' => $target->id, 'path' => $path]);
            }

            // Answers to a channel ticket keep reaching the customer from the target.
            if ($target->channel_id === null && $source->channel_id !== null) {
                $target->forceFill(['channel_id' => $source->channel_id]);
            }
            $target->forceFill(['updated_at' => now()])->save();
            $source->forceFill(['status' => 'closed', 'merged_into_id' => $target->id])->save();

            $changes = ['merged_into_id' => ['from' => $source->id, 'to' => $target->id]];
            AuditLog::record('ticket.merged', $source, $changes);
            AuditLog::record('ticket.merged', $target, $changes);

            return $oldFiles;
        });

        Storage::disk('local')->delete($oldFiles);
        Ticket::forgetSummaryCache($source->id);
        Ticket::forgetSummaryCache($target->id);
    }
}
