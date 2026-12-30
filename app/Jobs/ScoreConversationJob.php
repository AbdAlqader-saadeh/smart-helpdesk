<?php

namespace App\Jobs;

use App\Models\Ticket;
use App\Models\TicketQualityScore;
use App\Models\TicketReply;
use App\Services\AiAutomationService;
use App\Support\AiMeter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ScoreConversationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public int $timeout = 90;

    public function __construct(public int $ticketId) {}

    public function handle(AiAutomationService $ai): void
    {
        $ticket = Ticket::find($this->ticketId);
        if (! $ticket || $ticket->status !== 'resolved' || ! $ticket->organization->quality_scoring_enabled) {
            return;
        }

        // Internal notes are not part of what the customer experienced.
        $replies = $ticket->replies()->where('is_internal', false)->with('user:id,role')
            ->reorder()->latest('id')->limit(50)->get()->reverse()->values();
        $role = fn (TicketReply $reply): string => match (true) {
            (bool) $reply->is_automated => 'ai',
            (bool) $reply->user?->isStaff() => 'support',
            default => 'customer',
        };

        // Nothing to judge when nobody answered, or nothing new was said since the last score.
        $score = TicketQualityScore::query()->where('ticket_id', $ticket->id)->first() ?? new TicketQualityScore;
        if ($replies->every(fn (TicketReply $reply): bool => $role($reply) === 'customer')
            || (int) $score->last_reply_id === (int) $replies->last()->id) {
            return;
        }

        $result = AiMeter::for('quality', (int) $ticket->organization_id, fn () => $ai->scoreConversation(
            $ticket->title,
            $ticket->description,
            $replies->map(fn (TicketReply $reply): array => ['role' => $role($reply), 'body' => $reply->body])->all(),
            preg_match('/\p{Arabic}/u', $ticket->description) === 1 ? 'ar' : 'en',
        ));

        $score->forceFill($result + [
            'organization_id' => $ticket->organization_id,
            'ticket_id' => $ticket->id,
            'last_reply_id' => $replies->last()->id,
        ])->save();
    }
}
