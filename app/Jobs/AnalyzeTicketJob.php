<?php

namespace App\Jobs;

use App\Models\Ticket;
use App\Services\AiTicketService;
use App\Services\AutomationEngine;
use App\Support\AiMeter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class AnalyzeTicketJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * Seconds to wait before retrying the job.
     *
     * @var list<int>
     */
    public array $backoff = [10, 30, 60];

    public int $timeout = 90;

    public bool $deleteWhenMissingModels = true;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Ticket $ticket,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(AiTicketService $aiTicketService): void
    {
        $result = AiMeter::for('triage', (int) $this->ticket->organization_id, fn () => $aiTicketService->analyze(
            $this->ticket->title,
            $this->ticket->description,
        ));

        $this->ticket->refresh();

        $attributes = [
            'sentiment' => $result['sentiment'],
            'suggested_reply' => $result['suggested_reply'],
        ];

        // Keep a category chosen by a person; the AI only fills an empty one.
        if (blank($this->ticket->category)) {
            $attributes['category'] = $result['category'];
        }

        if ($this->ticket->priority_set_by_agent) {
            $finalPriority = (string) $this->ticket->priority;
        } else {
            $finalPriority = $result['priority'];
            if ($result['sentiment'] === 'angry') {
                $raised = Ticket::raisePriority($result['priority']);
                $finalPriority = Ticket::maxPriority((string) $this->ticket->priority, $raised);
            }
            $attributes['priority'] = $finalPriority;
        }

        $this->ticket->forceFill($attributes)->save();

        if (in_array($finalPriority, ['high', 'urgent'], true)) {
            SendHighPriorityTicketNotificationJob::dispatch($this->ticket)->afterCommit();
        }

        // After triage, so rules can read the category and sentiment.
        AutomationEngine::queue($this->ticket, 'ticket_created');

        // Queued after the rules, so a rule that makes the ticket urgent or closes it
        // is applied before the automatic answer is considered.
        if ($this->ticket->organization->auto_reply_enabled) {
            AutoReplyJob::dispatch($this->ticket->id)->afterCommit();
        }
    }

    /**
     * Handle a job failure after retries are exhausted.
     */
    public function failed(?Throwable $exception): void
    {
        Log::error('Failed to analyze ticket with Gemini AI.', [
            'ticket_id' => $this->ticket->id,
            'exception' => $exception?->getMessage(),
        ]);

        // Rules on other fields still apply when the AI is unavailable.
        AutomationEngine::queue($this->ticket, 'ticket_created');
    }
}
