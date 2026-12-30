<?php

namespace Tests\Feature;

use App\Models\KnowledgeArticle;
use App\Models\KnowledgeArticleChunk;
use App\Models\Organization;
use App\Services\AiTicketService;
use App\Services\KnowledgeBaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class VectorStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_database_still_decides_what_an_index_hit_may_return(): void
    {
        Queue::fake();
        config(['services.gemini.key' => 'k', 'services.qdrant.url' => 'http://qdrant.test', 'services.gemini.embedding_dimensions' => 2]);
        $mine = Organization::createWithSlug('Mine');
        $chunk = function (Organization $company, bool $published): int {
            $article = (new KnowledgeArticle)->forceFill(['organization_id' => $company->id, 'title' => 't', 'slug' => uniqid(), 'body' => 'b', 'is_published' => $published]);
            $article->save();
            $chunk = (new KnowledgeArticleChunk)->forceFill(['knowledge_article_id' => $article->id, 'chunk_index' => 0, 'content' => "c{$article->id}", 'embedding' => [1.0, 0.0], 'embedding_model' => app(AiTicketService::class)->embeddingModel()]);
            $chunk->save();

            return $chunk->id;
        };
        $allowed = $chunk($mine, true);
        $ids = [$allowed, $chunk($mine, false), $chunk(Organization::createWithSlug('Other'), true)];

        // A broken or stale index that returns drafts and another company's chunk.
        Http::fake([
            '*embedContent' => Http::response(['embedding' => ['values' => [1.0, 0.0]]]),
            'qdrant.test/*' => Http::response(['result' => ['points' => array_map(fn ($id) => ['id' => $id, 'score' => 1], $ids)]]),
        ]);

        $found = app(KnowledgeBaseService::class)->retrieveRelevantChunks('anything', $mine->id);

        $this->assertCount(1, $found);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/points/query') && $request['filter']['must'][0]['match']['value'] === $mine->id);
    }
}
