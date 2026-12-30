<?php

namespace App\Http\Controllers;

use App\Http\Requests\AskAssistantRequest;
use App\Services\KnowledgeBaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class AssistantController extends Controller
{
    /**
     * Answer a user question strictly from published knowledge-base articles.
     */
    public function ask(AskAssistantRequest $request, KnowledgeBaseService $knowledgeBaseService): JsonResponse
    {
        $question = $request->validated('question');

        try {
            $result = $knowledgeBaseService->answerQuestion($question, (int) $request->user()->organization_id, app()->getLocale());
        } catch (RuntimeException $exception) {
            Log::error('RAG help assistant request failed.', [
                'user_id' => $request->user()?->id,
                'exception' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => __('messages.assistant_unavailable'),
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return response()->json(['data' => $result]);
    }
}
