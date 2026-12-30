<?php

namespace App\Services;

use App\Models\KnowledgeArticle;
use App\Models\KnowledgeArticleChunk;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Optional Qdrant index over knowledge-base chunks. It only proposes chunk ids: MySQL
 * still decides which ones may be read, so a stale or wrong index cannot leak anything.
 */
class VectorStore
{
    private const COLLECTION = 'knowledge_chunks';

    public function enabled(): bool
    {
        return (string) config('services.qdrant.url') !== '';
    }

    /** Store an article's chunks, creating the collection on first use. */
    public function index(KnowledgeArticle $article): void
    {
        if (! $this->enabled()) {
            return;
        }

        $chunks = KnowledgeArticleChunk::where('knowledge_article_id', $article->id)->whereNotNull('embedding')->get();
        if ($chunks->isEmpty()) {
            return;
        }

        $path = '/collections/'.self::COLLECTION;
        if ($this->http()->get($path)->status() === 404) {
            $this->http()->put($path, ['vectors' => ['size' => count($chunks->first()->embedding), 'distance' => 'Cosine']])->throw();
        }

        $this->http()->put("{$path}/points?wait=true", ['points' => $chunks->map(fn (KnowledgeArticleChunk $chunk): array => [
            'id' => $chunk->id,
            'vector' => $chunk->embedding,
            'payload' => ['organization_id' => (int) $article->organization_id],
        ])->all()])->throw();
    }

    /**
     * The nearest chunk ids of one company, or null when the caller should scan the
     * database instead (not configured, or the service is down).
     *
     * @param  list<float>  $vector
     * @return Collection<int, int>|null
     */
    public function nearest(array $vector, int $organizationId, int $limit): ?Collection
    {
        if (! $this->enabled()) {
            return null;
        }

        try {
            $points = $this->http()->post('/collections/'.self::COLLECTION.'/points/query', [
                'query' => $vector,
                'limit' => $limit,
                'filter' => ['must' => [['key' => 'organization_id', 'match' => ['value' => $organizationId]]]],
            ])->throw()->json('result.points', []);

            return collect($points)->pluck('id')->map(fn ($id): int => (int) $id);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    private function http(): PendingRequest
    {
        $key = (string) config('services.qdrant.key');

        return Http::baseUrl(rtrim((string) config('services.qdrant.url'), '/'))
            ->acceptJson()->timeout(10)
            ->when($key !== '', fn (PendingRequest $request) => $request->withHeaders(['api-key' => $key]));
    }
}
