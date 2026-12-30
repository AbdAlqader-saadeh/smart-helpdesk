<?php

namespace App\Services;

use App\Models\KnowledgeArticleChunk;

/**
 * Retrieval-augmented help assistant service.
 * Strictly queries published knowledge-base articles — never reads any user tickets.
 */
class KnowledgeBaseService
{
    public const DEFAULT_CHUNK_MAX_CHARS = 700;

    public const DEFAULT_CHUNK_OVERLAP_CHARS = 100;

    public function __construct(
        private AiTicketService $aiTicketService,
        private VectorStore $vectorStore,
    ) {}

    /**
     * Split text into UTF-8-safe overlapping chunks along paragraph and sentence boundaries.
     *
     * @return list<string>
     */
    public function splitIntoChunks(
        string $text,
        int $maxChars = self::DEFAULT_CHUNK_MAX_CHARS,
        int $overlapChars = self::DEFAULT_CHUNK_OVERLAP_CHARS,
    ): array {
        $normalized = trim(preg_replace("/\r\n|\r/u", "\n", $text) ?? $text);
        if ($normalized === '') {
            return [];
        }

        $maxChars = max(100, $maxChars);
        $overlapChars = max(0, min($overlapChars, intdiv($maxChars, 3)));

        $paragraphs = preg_split("/\n{2,}/u", $normalized) ?: [$normalized];
        $units = [];

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }

            if (mb_strlen($paragraph, 'UTF-8') <= $maxChars) {
                $units[] = $paragraph;

                continue;
            }

            $sentences = preg_split('/(?<=[.!?؟۔])\s+/u', $paragraph) ?: [$paragraph];
            foreach ($sentences as $sentence) {
                $sentence = trim($sentence);
                if ($sentence === '') {
                    continue;
                }

                $length = mb_strlen($sentence, 'UTF-8');
                if ($length <= $maxChars) {
                    $units[] = $sentence;

                    continue;
                }

                $step = max(1, $maxChars - $overlapChars);
                for ($offset = 0; $offset < $length; $offset += $step) {
                    $slice = trim(mb_substr($sentence, $offset, $maxChars, 'UTF-8'));
                    if ($slice !== '') {
                        $units[] = $slice;
                    }
                    if ($offset + $maxChars >= $length) {
                        break;
                    }
                }
            }
        }

        $chunks = [];
        $current = '';

        foreach ($units as $unit) {
            if ($current === '') {
                $current = $unit;

                continue;
            }

            $candidate = "{$current}\n\n{$unit}";
            if (mb_strlen($candidate, 'UTF-8') <= $maxChars) {
                $current = $candidate;

                continue;
            }

            $chunks[] = $current;

            if ($overlapChars > 0) {
                $tail = trim(mb_substr($current, -$overlapChars, null, 'UTF-8'));
                $withOverlap = $tail !== '' ? "{$tail}\n\n{$unit}" : $unit;
                $current = mb_strlen($withOverlap, 'UTF-8') <= $maxChars ? $withOverlap : $unit;
            } else {
                $current = $unit;
            }
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return array_values($chunks);
    }

    /**
     * Retrieve the closest published knowledge-base chunks for a customer question.
     *
     * @return list<array{article_id: int, article_title: string, article_slug: string, content: string, score: float}>
     */
    public function retrieveRelevantChunks(string $question, int $organizationId, ?int $limit = null): array
    {
        $topK = max(1, min(10, $limit ?? (int) config('services.gemini.rag_top_k', 4)));
        $threshold = max(-1.0, min(1.0, (float) config('services.gemini.rag_similarity_threshold', 0.55)));
        $currentModel = $this->aiTicketService->embeddingModel();

        $queryVector = $this->aiTicketService->embedQuery($question);
        $dimensions = count($queryVector);
        $ranked = [];
        // With an index only its candidates are scored; without one, every chunk.
        $candidates = $this->vectorStore->nearest($queryVector, $organizationId, $topK * 3);

        KnowledgeArticleChunk::query()
            ->when($candidates !== null, static fn ($query) => $query->whereIn('id', $candidates))
            ->whereNotNull('embedding')
            ->whereHas('article', static fn ($query) => $query
                ->where('organization_id', $organizationId)
                ->where('is_published', true))
            ->with(['article:id,title,slug,is_published'])
            ->select(['id', 'knowledge_article_id', 'chunk_index', 'content', 'embedding', 'embedding_model'])
            ->chunkById(200, function ($chunks) use ($queryVector, $dimensions, $currentModel, $threshold, $topK, &$ranked): void {
                foreach ($chunks as $chunk) {
                    $article = $chunk->article;
                    $vector = $chunk->embedding;

                    if (! $article || ! is_array($vector) || count($vector) !== $dimensions) {
                        continue;
                    }

                    if ($chunk->embedding_model !== null && $chunk->embedding_model !== $currentModel) {
                        continue;
                    }

                    $score = AiTicketService::cosineSimilarity($queryVector, $vector);
                    if ($score < $threshold) {
                        continue;
                    }

                    $ranked[] = [
                        'article_id' => (int) $article->id,
                        'article_title' => (string) $article->title,
                        'article_slug' => (string) $article->slug,
                        'content' => (string) $chunk->content,
                        'score' => $score,
                    ];
                }

                usort(
                    $ranked,
                    static fn (array $a, array $b): int => $b['score'] <=> $a['score'] ?: $a['article_id'] <=> $b['article_id']
                );

                if (count($ranked) > $topK) {
                    $ranked = array_slice($ranked, 0, $topK);
                }
            });

        return $ranked;
    }

    /**
     * Answer a question strictly from published knowledge-base chunks, with verified article citations.
     *
     * @return array{found: bool, answer: string, citations: list<array{id: int, title: string, slug: string}>, offer_ticket: bool}
     */
    public function answerQuestion(string $question, int $organizationId, ?string $preferredLocale = null): array
    {
        $locale = $this->resolveLocale($question, $preferredLocale);
        $chunks = $this->retrieveRelevantChunks($question, $organizationId);

        if ($chunks === []) {
            return $this->notFoundResponse($locale);
        }

        $articlesById = [];
        foreach ($chunks as $chunk) {
            $articlesById[$chunk['article_id']] = [
                'id' => $chunk['article_id'],
                'title' => $chunk['article_title'],
                'slug' => $chunk['article_slug'],
            ];
        }

        $aiResult = $this->aiTicketService->answerFromKnowledgeBase($question, $chunks, $locale);

        if (! $aiResult['found']) {
            return [
                'found' => false,
                'answer' => $aiResult['answer'],
                'citations' => [],
                'offer_ticket' => true,
            ];
        }

        $citations = [];
        foreach ($aiResult['cited_article_ids'] as $articleId) {
            if (isset($articlesById[$articleId])) {
                $citations[] = $articlesById[$articleId];
            }
        }

        if ($citations === []) {
            return $this->notFoundResponse($locale);
        }

        return [
            'found' => true,
            'answer' => $aiResult['answer'],
            'citations' => $citations,
            'offer_ticket' => false,
        ];
    }

    /**
     * @return array{found: bool, answer: string, citations: list<array{id: int, title: string, slug: string}>, offer_ticket: bool}
     */
    private function notFoundResponse(string $locale): array
    {
        return [
            'found' => false,
            'answer' => trans('messages.assistant_no_match', [], $locale),
            'citations' => [],
            'offer_ticket' => true,
        ];
    }

    private function resolveLocale(string $question, ?string $preferredLocale): string
    {
        if (preg_match('/\p{Arabic}/u', $question) === 1) {
            return 'ar';
        }

        return $preferredLocale === 'ar' ? 'ar' : 'en';
    }
}
