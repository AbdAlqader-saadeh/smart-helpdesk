<?php

namespace App\Http\Controllers;

use App\Services\VoiceTranscriber;
use App\Support\AiMeter;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;

class TranscriptionController extends Controller
{
    /** Returns the text for the person to check and send; nothing is saved. */
    public function store(Request $request, VoiceTranscriber $transcriber): JsonResponse
    {
        $request->validate([
            'audio' => ['bail', 'required', 'file', 'max:2048', function (string $attribute, mixed $value, Closure $fail): void {
                // Checked on the file's content, not the name or type the browser claims.
                if (! isset(VoiceTranscriber::TYPES[$value->getMimeType()])) {
                    $fail(__('messages.unsupported_audio'));
                }
            }],
        ]);
        $file = $request->file('audio');

        try {
            $text = AiMeter::for('voice', (int) $request->user()->organization_id, fn (): string => $transcriber->transcribe(
                $file->get(),
                VoiceTranscriber::TYPES[$file->getMimeType()],
            ));
        } catch (RuntimeException $exception) {
            report($exception);

            return response()->json(['message' => __('messages.transcription_failed')], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return response()->json(['data' => ['text' => $text]]);
    }
}
