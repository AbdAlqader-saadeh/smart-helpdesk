<?php

namespace App\Console\Commands;

use App\Jobs\GenerateTicketEmbeddingJob;
use App\Models\Ticket;
use App\Services\AiTicketService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

class BackfillTicketEmbeddings extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tickets:backfill-embeddings
                            {--chunk=100 : Number of tickets to process per batch}
                            {--force : Recompute embeddings even when already present for the current model}
                            {--sync : Compute embeddings synchronously instead of queueing jobs}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Backfill Gemini embeddings for tickets missing or using an outdated embedding model';

    /**
     * Execute the console command.
     */
    public function handle(AiTicketService $aiTicketService): int
    {
        $chunkSize = (int) $this->option('chunk');
        if ($chunkSize < 1) {
            $this->error('The --chunk option must be at least 1.');

            return self::INVALID;
        }

        $force = (bool) $this->option('force');
        $sync = (bool) $this->option('sync');
        $currentModel = $aiTicketService->embeddingModel();

        $query = Ticket::query()->select(['id', 'title', 'description', 'embedding_model']);

        if (! $force) {
            $query->where(static function (Builder $builder) use ($currentModel): void {
                $builder->whereNull('embedding')
                    ->orWhereNull('embedding_model')
                    ->orWhere('embedding_model', '!=', $currentModel);
            });
        }

        $processed = 0;
        $failed = 0;

        $query->chunkById($chunkSize, function ($tickets) use ($sync, $aiTicketService, &$processed, &$failed): void {
            foreach ($tickets as $ticket) {
                if ($sync) {
                    try {
                        (new GenerateTicketEmbeddingJob($ticket))->handle($aiTicketService);
                        $processed++;
                    } catch (Throwable $exception) {
                        $failed++;
                        $this->error("Ticket #{$ticket->id} failed: {$exception->getMessage()}");
                    }
                } else {
                    GenerateTicketEmbeddingJob::dispatch($ticket);
                    $processed++;
                }
            }
        });

        if ($sync) {
            $this->info("Backfilled {$processed} ticket(s) synchronously using {$currentModel} ({$failed} failed).");

            return $failed > 0 ? self::FAILURE : self::SUCCESS;
        }

        $this->info("Queued embedding jobs for {$processed} ticket(s) using {$currentModel}.");

        return self::SUCCESS;
    }
}
