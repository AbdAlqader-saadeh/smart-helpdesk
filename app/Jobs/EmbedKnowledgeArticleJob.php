<?php

namespace App\Jobs;

use App\Models\KnowledgeArticle;
use App\Models\KnowledgeArticleChunk;
use App\Services\AiTicketService;
use App\Services\KnowledgeBaseService;
use App\Services\VectorStore;
use App\Support\AiMeter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class EmbedKnowledgeArticleJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * Seconds to wait before retrying the job.
     *
     * @var list<int>
     */
    public array $backoff = [10, 30, 60];

    public int $timeout = 120;

    public bool $deleteWhenMissingModels = true;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public KnowledgeArticle $article,
    ) {}

    /**
     * Split the article into chunks, compute embeddings, and atomically replace stored chunks.
     */
    public function handle(KnowledgeBaseService $knowledgeBaseService, AiTicketService $aiTicketService): void
    {
        $chunks = $knowledgeBaseService->splitIntoChunks($this->article->body);
        $modelId = $aiTicketService->embeddingModel();
        $prepared = [];

        foreach ($chunks as $index => $content) {
            $vector = AiMeter::for('knowledge', (int) $this->article->organization_id, fn () => $aiTicketService->embedDocument($this->article->title, $content));
            $prepared[] = [
                'chunk_index' => $index,
                'content' => $content,
                'embedding' => $vector,
                'embedding_model' => $modelId,
            ];
        }

        // Replace stored chunks only after all Gemini embedding calls succeed.
        DB::transaction(function () use ($prepared): void {
            $this->article->chunks()->delete();

            foreach ($prepared as $item) {
                $chunk = new KnowledgeArticleChunk;
                $chunk->forceFill([
                    'knowledge_article_id' => $this->article->id,
                    'chunk_index' => $item['chunk_index'],
                    'content' => $item['content'],
                    'embedding' => $item['embedding'],
                    'embedding_model' => $item['embedding_model'],
                ])->save();
            }
        });

        app(VectorStore::class)->index($this->article);
    }

    /**
     * Handle a job failure after retries are exhausted.
     */
    public function failed(?Throwable $exception): void
    {
        Log::error('Failed to embed knowledge-base article.', [
            'article_id' => $this->article->id,
            'exception' => $exception?->getMessage(),
        ]);
    }
}
