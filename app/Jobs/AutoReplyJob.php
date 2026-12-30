<?php

namespace App\Jobs;

use App\Models\KnowledgeArticle;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Services\AiAutomationService;
use App\Services\KnowledgeBaseService;
use App\Support\AiMeter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Answers a new ticket from the published knowledge base, or does nothing.
 * Queued after triage, because urgency and sentiment decide whether it may run.
 */
class AutoReplyJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public int $timeout = 180;

    public function __construct(public int $ticketId) {}

    public function handle(KnowledgeBaseService $knowledgeBase, AiAutomationService $ai): void
    {
        $ticket = Ticket::find($this->ticketId);
        if (! $ticket || ! $this->allowed($ticket)) {
            return;
        }

        $organizationId = (int) $ticket->organization_id;
        $question = "{$ticket->title}\n\n{$ticket->description}";
        $answer = AiMeter::for('auto_reply', $organizationId, fn (): ?array => $this->answer($question, $organizationId, $knowledgeBase, $ai));
        if ($answer === null) {
            return;
        }

        // The AI calls take a while: staff may have replied, or the setting changed.
        DB::transaction(function () use ($answer, $question): void {
            $ticket = Ticket::query()->lockForUpdate()->find($this->ticketId);
            if (! $ticket || ! $this->allowed($ticket)) {
                return;
            }

            $ticket->forceFill(['auto_replied_at' => now()])->save();

            $locale = preg_match('/\p{Arabic}/u', $question) === 1 ? 'ar' : 'en';
            $line = fn (string $key): string => trans("ai_automation.{$key}", [], $locale);
            $body = $line('reply_label')."\n\n".$answer['answer']."\n\n".$line('reply_sources')."\n- ".implode("\n- ", $answer['sources']);
            // Chat and email customers have no buttons, so tell them how to reach a person.
            if ($ticket->channel_id !== null) {
                $body .= "\n\n".$line('reply_channel_footer');
            }

            // No author: it is not a staff reply, so it never counts as the SLA first response.
            (new TicketReply(['body' => $body]))->forceFill([
                'ticket_id' => $ticket->id,
                'user_id' => null,
                'is_automated' => true,
            ])->save();
        });
    }

    private function allowed(Ticket $ticket): bool
    {
        return (bool) $ticket->organization->auto_reply_enabled
            && $ticket->auto_replied_at === null
            && $ticket->status === 'open'
            && $ticket->priority !== 'urgent'
            // No sentiment means triage did not finish: we do not know, so stay quiet.
            && $ticket->sentiment !== null
            && $ticket->sentiment !== 'angry'
            && $ticket->user->isCustomer()
            // Anyone but the customer (including an internal note) means staff are on it.
            && $ticket->replies()->where(fn ($query) => $query->whereNull('user_id')->orWhere('user_id', '!=', $ticket->user_id))->doesntExist();
    }

    /** @return array{answer: string, sources: list<string>}|null null unless it is safe to send */
    private function answer(string $question, int $organizationId, KnowledgeBaseService $knowledgeBase, AiAutomationService $ai): ?array
    {
        $result = $knowledgeBase->answerQuestion($question, $organizationId);
        if (! $result['found'] || $result['citations'] === []) {
            return null;
        }

        $articles = KnowledgeArticle::query()
            ->where('organization_id', $organizationId)
            ->where('is_published', true)
            ->whereIn('id', array_column($result['citations'], 'id'))
            ->get(['title', 'body']);
        if ($articles->count() !== count($result['citations'])) {
            return null;
        }

        // Links, addresses and long numbers must be copied from a cited article.
        preg_match_all('~(?:https?://|www\.)[^\s<>"\')\]]+|[\p{L}\p{N}._%+-]+@[\p{L}\p{N}.-]+\.\p{L}{2,}|\+?\d(?:[ -]?\d){6,}~u', $result['answer'], $matches);
        $source = mb_strtolower($articles->map(fn (KnowledgeArticle $article): string => "{$article->title}\n{$article->body}")->implode("\n"));
        foreach ($matches[0] as $detail) {
            if (! str_contains($source, mb_strtolower(rtrim($detail, '.,;:!?،؛؟')))) {
                return null;
            }
        }

        if (! $ai->isGrounded($result['answer'], $articles->map->only('title', 'body')->all())) {
            return null;
        }

        return ['answer' => $result['answer'], 'sources' => array_column($result['citations'], 'title')];
    }
}
