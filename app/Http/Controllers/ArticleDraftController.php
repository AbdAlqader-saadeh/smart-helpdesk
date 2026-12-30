<?php

namespace App\Http\Controllers;

use App\Http\Resources\KnowledgeArticleResource;
use App\Jobs\EmbedKnowledgeArticleJob;
use App\Models\KnowledgeArticle;
use App\Models\Ticket;
use App\Services\ArticleDrafter;
use App\Support\AiMeter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class ArticleDraftController extends Controller
{
    /** Save an AI draft of a help article, unpublished, for a person to review. */
    public function store(Request $request, Ticket $ticket, ArticleDrafter $drafter): JsonResponse
    {
        abort_unless($request->user()->isStaff(), Response::HTTP_FORBIDDEN);
        Gate::authorize('view', $ticket);
        Gate::authorize('create', KnowledgeArticle::class);
        abort_unless(in_array($ticket->status, ['resolved', 'closed'], true), Response::HTTP_UNPROCESSABLE_ENTITY, __('messages.article_draft_unresolved'));

        try {
            $draft = AiMeter::for('article_draft', (int) $ticket->organization_id, fn () => $drafter->draft($ticket));
        } catch (RuntimeException $exception) {
            report($exception);

            return response()->json(['message' => __('messages.article_draft_failed')], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        $article = new KnowledgeArticle($draft + ['is_published' => false]);
        $article->forceFill([
            'slug' => KnowledgeArticle::generateUniqueSlug($draft['title']),
            'created_by' => $request->user()->id,
            'organization_id' => $ticket->organization_id,
        ])->save();

        // Embedded now so publishing it is enough; search only reads published articles.
        EmbedKnowledgeArticleJob::dispatch($article)->afterCommit();

        return (new KnowledgeArticleResource($article))->response()->setStatusCode(Response::HTTP_CREATED);
    }
}
