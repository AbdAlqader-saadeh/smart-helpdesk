<?php

namespace App\Services;

use App\Models\Ticket;

class SimilarTickets
{
    /**
     * The closest tickets of the same organization by embedding similarity.
     *
     * @return list<array{ticket: Ticket, score: float}>
     */
    public function for(Ticket $ticket, int $limit = 3): array
    {
        $source = $ticket->embedding;
        if (! is_array($source) || $source === []) {
            return [];
        }

        $threshold = max(-1.0, min(1.0, (float) config('services.gemini.similarity_threshold', 0.70)));
        $ranked = [];

        Ticket::query()
            ->where('organization_id', $ticket->organization_id)
            ->whereKeyNot($ticket->getKey())
            ->whereNotNull('embedding')
            ->with('assignee:id,name')
            ->chunkById(200, function ($candidates) use ($ticket, $source, $threshold, $limit, &$ranked): void {
                foreach ($candidates as $candidate) {
                    $embedding = $candidate->embedding;
                    if (! is_array($embedding) || count($embedding) !== count($source)) {
                        continue;
                    }

                    // Vectors from different models are not comparable.
                    if ($ticket->embedding_model !== null && $candidate->embedding_model !== null && $candidate->embedding_model !== $ticket->embedding_model) {
                        continue;
                    }

                    $score = AiTicketService::cosineSimilarity($source, $embedding);
                    if ($score >= $threshold) {
                        $ranked[] = ['ticket' => $candidate, 'score' => $score];
                    }
                }

                usort($ranked, static fn (array $a, array $b): int => $b['score'] <=> $a['score'] ?: $a['ticket']->id <=> $b['ticket']->id);
                $ranked = array_slice($ranked, 0, $limit);
            });

        return $ranked;
    }
}
