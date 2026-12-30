<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\RetentionPolicy;
use App\Models\Ticket;
use Illuminate\Console\Command;

class PurgeClosedTickets extends Command
{
    protected $signature = 'tickets:purge-closed';

    protected $description = 'Permanently delete closed tickets older than each organization\'s retention period';

    public function handle(): int
    {
        $deleted = 0;

        RetentionPolicy::query()->where('closed_ticket_days', '>=', 1)->eachById(function (RetentionPolicy $policy) use (&$deleted): void {
            Ticket::query()
                ->where('organization_id', $policy->organization_id)
                ->where('status', 'closed')
                ->where('closed_at', '<=', now()->subDays($policy->closed_ticket_days))
                ->eachById(function (Ticket $ticket) use ($policy, &$deleted): void {
                    AuditLog::record('ticket.purged', $ticket, ['retention_days' => $policy->closed_ticket_days]);
                    Ticket::forgetSummaryCache($ticket->id);
                    // Rows cascade in the database; the model removes the attachment files.
                    $ticket->delete();
                    $deleted++;
                });
        });

        $this->info("Deleted {$deleted} closed ticket(s).");

        return self::SUCCESS;
    }
}
