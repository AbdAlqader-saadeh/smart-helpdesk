<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreKnowledgeArticleRequest;
use App\Http\Requests\UpdateKnowledgeArticleRequest;
use App\Http\Resources\KnowledgeArticleResource;
use App\Jobs\EmbedKnowledgeArticleJob;
use App\Models\KnowledgeArticle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class KnowledgeArticleController extends Controller
{
    /**
     * Display a listing of knowledge-base articles (admin only).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', KnowledgeArticle::class);

        $articles = KnowledgeArticle::query()
            ->where('organization_id', $request->user()->organization_id)
            ->withCount([
                'chunks',
                'chunks as embedded_chunks_count' => static fn ($q) => $q->whereNotNull('embedding'),
            ])
            ->latest()
            ->paginate(20);

        return KnowledgeArticleResource::collection($articles);
    }

    /**
     * Store a newly created knowledge-base article and queue chunk embedding.
     */
    public function store(StoreKnowledgeArticleRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $article = new KnowledgeArticle([
            'title' => $validated['title'],
            'body' => $validated['body'],
            'locale' => $validated['locale'],
            'is_published' => $validated['is_published'] ?? true,
        ]);

        $article->forceFill([
            'slug' => KnowledgeArticle::generateUniqueSlug($validated['title']),
            'created_by' => $request->user()->id,
            'organization_id' => $request->user()->organization_id,
        ])->save();

        EmbedKnowledgeArticleJob::dispatch($article)->afterCommit();

        $article->loadCount([
            'chunks',
            'chunks as embedded_chunks_count' => static fn ($q) => $q->whereNotNull('embedding'),
        ]);

        return (new KnowledgeArticleResource($article))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified knowledge-base article (admin only).
     */
    public function show(KnowledgeArticle $knowledgeArticle): KnowledgeArticleResource
    {
        Gate::authorize('view', $knowledgeArticle);

        $knowledgeArticle->loadCount([
            'chunks',
            'chunks as embedded_chunks_count' => static fn ($q) => $q->whereNotNull('embedding'),
        ]);

        return new KnowledgeArticleResource($knowledgeArticle);
    }

    /**
     * Update the specified knowledge-base article and re-embed when title or body changes.
     */
    public function update(UpdateKnowledgeArticleRequest $request, KnowledgeArticle $knowledgeArticle): KnowledgeArticleResource
    {
        $validated = $request->validated();

        $knowledgeArticle->fill($validated);
        if ($knowledgeArticle->isDirty('title')) {
            $knowledgeArticle->forceFill([
                'slug' => KnowledgeArticle::generateUniqueSlug($knowledgeArticle->title, $knowledgeArticle->id),
            ]);
        }

        $knowledgeArticle->save();

        if ($knowledgeArticle->wasChanged(['title', 'body'])) {
            EmbedKnowledgeArticleJob::dispatch($knowledgeArticle)->afterCommit();
        }

        $knowledgeArticle->refresh()->loadCount([
            'chunks',
            'chunks as embedded_chunks_count' => static fn ($q) => $q->whereNotNull('embedding'),
        ]);

        return new KnowledgeArticleResource($knowledgeArticle);
    }

    /**
     * Remove the specified knowledge-base article and cascade-delete its chunks.
     */
    public function destroy(KnowledgeArticle $knowledgeArticle): Response
    {
        Gate::authorize('delete', $knowledgeArticle);

        $knowledgeArticle->delete();

        return response()->noContent();
    }
}
