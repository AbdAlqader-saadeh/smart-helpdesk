<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketRequest;
use App\Http\Resources\TicketResource;
use App\Jobs\AnalyzeTicketJob;
use App\Jobs\GenerateTicketEmbeddingJob;
use App\Models\Ticket;
use App\Services\AiTicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class TicketController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Ticket::class);

        $query = Ticket::query()
            ->where('organization_id', $request->user()->organization_id)
            ->latest();

        if ($request->user()->isStaff()) {
            $query->with('assignee:id,name');
        }

        if ($request->user()->isCustomer()) {
            $query->where('user_id', $request->user()->id);
        }

        return TicketResource::collection($query->paginate(15));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTicketRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $ticket = new Ticket([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'category' => $validated['category'] ?? null,
        ]);

        $ticket->forceFill([
            'user_id' => $request->user()->id,
            'suggested_reply' => $validated['suggested_reply'] ?? null,
            'status' => $validated['status'] ?? 'open',
            'priority' => $validated['priority'] ?? 'medium',
            'priority_set_by_agent' => array_key_exists('priority', $validated),
        ])->save();

        AnalyzeTicketJob::dispatch($ticket)->afterCommit();
        GenerateTicketEmbeddingJob::dispatch($ticket)->afterCommit();

        return (new TicketResource($ticket))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(Ticket $ticket): TicketResource
    {
        Gate::authorize('view', $ticket);

        return new TicketResource($ticket);
    }

    /**
     * Display up to three most similar tickets using cosine similarity.
     */
    public function similar(Request $request, Ticket $ticket): JsonResponse
    {
        Gate::authorize('viewSimilar', $ticket);

        $sourceEmbedding = $ticket->embedding;
        if (! is_array($sourceEmbedding) || $sourceEmbedding === []) {
            return response()->json(['data' => []]);
        }

        $dimensions = count($sourceEmbedding);
        $sourceModel = $ticket->embedding_model;
        $threshold = max(-1.0, min(1.0, (float) config('services.gemini.similarity_threshold', 0.70)));
        $ranked = [];

        Ticket::query()
            ->where('organization_id', $ticket->organization_id)
            ->whereKeyNot($ticket->getKey())
            ->whereNotNull('embedding')
            ->select([
                'id',
                'user_id',
                'title',
                'description',
                'status',
                'priority',
                'category',
                'suggested_reply',
                'embedding',
                'embedding_model',
                'created_at',
                'updated_at',
            ])
            ->chunkById(200, function ($candidates) use ($sourceEmbedding, $dimensions, $sourceModel, $threshold, &$ranked): void {
                foreach ($candidates as $candidate) {
                    $candidateEmbedding = $candidate->embedding;
                    if (! is_array($candidateEmbedding) || count($candidateEmbedding) !== $dimensions) {
                        continue;
                    }

                    if ($sourceModel !== null && $candidate->embedding_model !== null && $candidate->embedding_model !== $sourceModel) {
                        continue;
                    }

                    $score = AiTicketService::cosineSimilarity($sourceEmbedding, $candidateEmbedding);
                    if ($score < $threshold) {
                        continue;
                    }

                    $ranked[] = [
                        'ticket' => $candidate,
                        'score' => $score,
                    ];
                }

                usort(
                    $ranked,
                    static fn (array $a, array $b): int => $b['score'] <=> $a['score'] ?: $a['ticket']->id <=> $b['ticket']->id
                );

                if (count($ranked) > 3) {
                    $ranked = array_slice($ranked, 0, 3);
                }
            });

        $data = array_map(static function (array $entry) use ($request): array {
            $payload = (new TicketResource($entry['ticket']))->resolve($request);
            $payload['similarity'] = round($entry['score'], 6);

            return $payload;
        }, $ranked);

        return response()->json(['data' => $data]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTicketRequest $request, Ticket $ticket): TicketResource
    {
        $validated = $request->validated();

        $fillableFields = array_intersect_key($validated, array_flip(['title', 'description', 'category']));
        if ($fillableFields !== []) {
            $ticket->fill($fillableFields);
        }

        $protectedFields = array_intersect_key($validated, array_flip(['status', 'priority', 'suggested_reply', 'assignee_id', 'team_id']));
        if (array_key_exists('priority', $protectedFields) && ($request->user()->isAgent() || $request->user()->isAdmin())) {
            $protectedFields['priority_set_by_agent'] = true;
        }
        if ($protectedFields !== []) {
            $ticket->forceFill($protectedFields);
        }

        $ticket->save();

        if ($ticket->wasChanged(['title', 'description'])) {
            Ticket::forgetSummaryCache($ticket->id);
            GenerateTicketEmbeddingJob::dispatch($ticket)->afterCommit();
        }

        return new TicketResource($ticket->refresh());
    }

    /**
     * Summarize the ticket and its replies for agents and admins, caching until a new reply arrives.
     */
    public function summarize(Request $request, Ticket $ticket, AiTicketService $aiTicketService): JsonResponse
    {
        Gate::authorize('summarize', $ticket);

        $locale = app()->getLocale() === 'ar' ? 'ar' : 'en';
        $cacheKey = Ticket::summaryCacheKey($ticket->id, $locale);

        $replyStats = $ticket->replies()
            ->reorder()
            ->selectRaw('COUNT(*) as reply_count, MAX(id) as last_reply_id')
            ->first();
        $replyCount = (int) ($replyStats->reply_count ?? 0);
        $lastReplyId = (int) ($replyStats->last_reply_id ?? 0);

        $cached = Cache::get($cacheKey);
        if (
            is_array($cached)
            && is_array($cached['summary'] ?? null)
            && (int) ($cached['reply_count'] ?? -1) === $replyCount
            && (int) ($cached['last_reply_id'] ?? -1) === $lastReplyId
        ) {
            return response()->json([
                'data' => array_merge($cached['summary'], [
                    'cached' => true,
                    'reply_count' => $replyCount,
                    'generated_at' => $cached['generated_at'] ?? null,
                ]),
            ]);
        }

        $replies = $ticket->replies()
            ->with('user:id,name,role')
            ->reorder()
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->reverse()
            ->values();

        $replyPayload = $replies->map(static fn ($reply): array => [
            'role' => $reply->user?->role ?? 'user',
            'author' => $reply->user?->name ?? 'User',
            'body' => $reply->body,
            'created_at' => $reply->created_at?->toIso8601String(),
        ])->all();

        try {
            $summary = $aiTicketService->summarize($ticket->title, $ticket->description, $replyPayload, $locale);
        } catch (RuntimeException $exception) {
            Log::error('Ticket summarization failed.', [
                'ticket_id' => $ticket->id,
                'user_id' => $request->user()?->id,
                'exception' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => __('messages.summary_unavailable'),
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        $generatedAt = now()->toIso8601String();
        Cache::put($cacheKey, [
            'summary' => $summary,
            'reply_count' => $replyCount,
            'last_reply_id' => $lastReplyId,
            'generated_at' => $generatedAt,
        ], now()->addDays(7));

        return response()->json([
            'data' => array_merge($summary, [
                'cached' => false,
                'reply_count' => $replyCount,
                'generated_at' => $generatedAt,
            ]),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Ticket $ticket): Response
    {
        Gate::authorize('delete', $ticket);

        $ticket->delete();

        return response()->noContent();
    }
}
