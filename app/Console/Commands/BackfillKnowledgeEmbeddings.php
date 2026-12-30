<?php

namespace App\Console\Commands;

use App\Jobs\EmbedKnowledgeArticleJob;
use App\Models\KnowledgeArticle;
use App\Services\AiTicketService;
use App\Services\KnowledgeBaseService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

class BackfillKnowledgeEmbeddings extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'kb:backfill-embeddings
                            {--chunk=50 : Number of articles to process per batch}
                            {--force : Re-chunk and re-embed all articles}
                            {--sync : Compute embeddings synchronously instead of queueing jobs}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Chunk and embed knowledge-base articles missing or using an outdated embedding model';

    /**
     * Execute the console command.
     */
    public function handle(KnowledgeBaseService $knowledgeBaseService, AiTicketService $aiTicketService): int
    {
        $chunkSize = (int) $this->option('chunk');
        if ($chunkSize < 1) {
            $this->error('The --chunk option must be at least 1.');

            return self::INVALID;
        }

        $force = (bool) $this->option('force');
        $sync = (bool) $this->option('sync');
        $currentModel = $aiTicketService->embeddingModel();

        $query = KnowledgeArticle::query()->select(['id', 'title', 'body']);

        if (! $force) {
            $query->where(static function (Builder $builder) use ($currentModel): void {
                $builder->whereDoesntHave('chunks')
                    ->orWhereHas('chunks', static function (Builder $chunkQuery) use ($currentModel): void {
                        $chunkQuery->whereNull('embedding')
                            ->orWhereNull('embedding_model')
                            ->orWhere('embedding_model', '!=', $currentModel);
                    });
            });
        }

        $processed = 0;
        $failed = 0;

        $query->chunkById($chunkSize, function ($articles) use ($sync, $knowledgeBaseService, $aiTicketService, &$processed, &$failed): void {
            foreach ($articles as $article) {
                if ($sync) {
                    try {
                        (new EmbedKnowledgeArticleJob($article))->handle($knowledgeBaseService, $aiTicketService);
                        $processed++;
                    } catch (Throwable $exception) {
                        $failed++;
                        $this->error("Article #{$article->id} failed: {$exception->getMessage()}");
                    }
                } else {
                    EmbedKnowledgeArticleJob::dispatch($article);
                    $processed++;
                }
            }
        });

        if ($sync) {
            $this->info("Embedded {$processed} knowledge-base article(s) synchronously using {$currentModel} ({$failed} failed).");

            return $failed > 0 ? self::FAILURE : self::SUCCESS;
        }

        $this->info("Queued embedding jobs for {$processed} knowledge-base article(s) using {$currentModel}.");

        return self::SUCCESS;
    }
}
