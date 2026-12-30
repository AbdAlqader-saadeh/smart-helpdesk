<?php

namespace App\Http\Controllers;

use App\Models\AssistantConversation;
use App\Services\StreamingAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AssistantConversationController extends Controller
{
    /** The user's latest conversation, so a reload does not lose it. */
    public function latest(Request $request): JsonResponse
    {
        $conversation = AssistantConversation::where('user_id', $request->user()->id)->latest('updated_at')->latest('id')->first();

        return response()->json(['data' => $conversation ? [
            'id' => $conversation->id,
            'messages' => $conversation->messages()->reorder()->latest('id')->limit(30)
                ->get(['id', 'role', 'content', 'citations'])->reverse()->values(),
        ] : null]);
    }

    /** Server-sent events: "delta" pieces, then one "done" with the verified result. */
    public function stream(Request $request, StreamingAssistant $assistant): StreamedResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'min:3', 'max:1000'],
            'conversation_id' => ['nullable', 'integer'],
        ]);
        $user = $request->user();
        $locale = preg_match('/\p{Arabic}/u', $data['question']) === 1 ? 'ar' : app()->getLocale();

        // Someone else's conversation is a 404, before any byte is sent.
        $conversation = isset($data['conversation_id'])
            ? AssistantConversation::where('user_id', $user->id)->findOrFail($data['conversation_id'])
            : null;
        $history = $conversation?->messages->map->only(['role', 'content'])->all() ?? [];

        return response()->stream(function () use ($assistant, $data, $user, $locale, $conversation, $history): void {
            try {
                $answer = $assistant->answer($data['question'], (int) $user->organization_id, $locale, $history);
                foreach ($answer as $piece) {
                    $this->send('delta', ['text' => $piece]);
                }
                $result = $answer->getReturn();

                // Saved only when there is an answer, so history has no half turns.
                $conversation = DB::transaction(function () use ($conversation, $user, $data, $result): AssistantConversation {
                    $conversation ??= AssistantConversation::create(['user_id' => $user->id]);
                    $conversation->messages()->create(['role' => 'user', 'content' => $data['question']]);
                    $conversation->messages()->create(['role' => 'assistant', 'content' => $result['answer'], 'citations' => $result['citations']]);
                    $conversation->touch();

                    return $conversation;
                });

                $this->send('done', $result + ['conversation_id' => $conversation->id]);
            } catch (Throwable $exception) {
                report($exception);
                $this->send('error', ['message' => __('messages.assistant_unavailable')]);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no', // nginx must not hold the pieces back
        ]);
    }

    private function send(string $event, array $data): void
    {
        echo "event: {$event}\ndata: ".json_encode($data, JSON_UNESCAPED_UNICODE)."\n\n";
        if (ob_get_level() > 0) {
            ob_flush();
        }
        flush();
    }
}
