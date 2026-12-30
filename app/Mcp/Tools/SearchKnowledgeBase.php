<?php

namespace App\Mcp\Tools;

use App\Services\KnowledgeBaseService;
use App\Support\AiMeter;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use RuntimeException;

#[Description("Search your company's published help articles.")]
#[IsReadOnly]
class SearchKnowledgeBase extends Tool
{
    public function handle(Request $request, KnowledgeBaseService $knowledgeBase): Response
    {
        $query = $request->validate(['query' => ['required', 'string', 'max:1000']])['query'];
        $organizationId = (int) $request->user()->organization_id;

        try {
            $chunks = AiMeter::for('mcp', $organizationId, fn () => $knowledgeBase->retrieveRelevantChunks($query, $organizationId));
        } catch (RuntimeException $exception) {
            report($exception);

            return Response::error('Search is unavailable right now.');
        }

        return Response::json(array_map(
            fn (array $chunk): array => ['title' => $chunk['article_title'], 'content' => $chunk['content']],
            $chunks,
        ));
    }

    public function schema(JsonSchema $schema): array
    {
        return ['query' => $schema->string()->required()];
    }
}
