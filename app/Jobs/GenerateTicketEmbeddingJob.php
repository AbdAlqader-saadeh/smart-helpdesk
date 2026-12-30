<?php

namespace App\Jobs;

use App\Models\Ticket;
use App\Services\AiTicketService;
use App\Support\AiMeter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerateTicketEmbeddingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * Seconds to wait before retrying the job.
     *
     * @var list<int>
     */
    public array $backoff = [10, 30, 60];

    public int $timeout = 60;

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
        $embedding = AiMeter::for('similar', (int) $this->ticket->organization_id, fn () => $aiTicketService->embed(
            $this->ticket->title,
            $this->ticket->description,
        ));

        $this->ticket->forceFill([
            'embedding' => $embedding,
            'embedding_model' => $aiTicketService->embeddingModel(),
        ])->save();
    }

    /**
     * Handle a job failure after retries are exhausted.
     */
    public function failed(?Throwable $exception): void
    {
        Log::error('Failed to generate ticket embedding with Gemini AI.', [
            'ticket_id' => $this->ticket->id,
            'exception' => $exception?->getMessage(),
        ]);
    }
}
