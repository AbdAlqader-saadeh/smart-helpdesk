<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Services\InboundMessages;
use App\Services\KnowledgeBaseService;
use App\Support\AiMeter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

/** The help box embedded on a company's own website. Visitors are anonymous. */
class WidgetController extends Controller
{
    public function show(string $key): View
    {
        return view('widget', ['key' => $key, 'company' => $this->channel($key)->organization->name]);
    }

    /** Answers from published articles only. */
    public function ask(Request $request, string $key, KnowledgeBaseService $knowledgeBase): JsonResponse
    {
        $channel = $this->channel($key);
        $question = $request->validate(['question' => ['required', 'string', 'min:3', 'max:1000']])['question'];

        try {
            $result = AiMeter::for('widget', (int) $channel->organization_id, fn () => $knowledgeBase->answerQuestion($question, (int) $channel->organization_id, app()->getLocale()));
        } catch (RuntimeException $exception) {
            report($exception);

            return response()->json(['message' => __('messages.assistant_unavailable')], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return response()->json(['data' => ['found' => $result['found'], 'answer' => $result['answer']]]);
    }

    /** The answer never says whether the email has an account. */
    public function message(Request $request, string $key, InboundMessages $inbound): JsonResponse
    {
        $channel = $this->channel($key);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'min:3', 'max:4000'],
        ]);

        $inbound->receive($channel, $data['email'], $data['name'], '', $data['message'], (string) Str::uuid());

        return response()->json(['message' => __('messages.widget_received')], Response::HTTP_CREATED);
    }

    private function channel(string $key): Channel
    {
        $channel = Channel::findByToken($key);
        abort_unless($channel?->type === 'widget', Response::HTTP_NOT_FOUND);

        return $channel;
    }
}
