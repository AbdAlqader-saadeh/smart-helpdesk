<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Webhook;
use App\Support\SafeUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WebhookController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->requireAdmin($request);

        return response()->json(['data' => Webhook::where('organization_id', $request->user()->organization_id)
            ->latest('id')->get()->map(fn (Webhook $webhook) => $this->present($webhook))]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->requireAdmin($request);
        $data = $request->validate([
            'type' => ['required', Rule::in(['generic', 'slack'])],
            'url' => ['required', 'url', 'max:500'],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => [Rule::in(Webhook::EVENTS)],
        ]);

        if (SafeUrl::options($data['url']) === null) {
            throw ValidationException::withMessages(['url' => [__('messages.webhook_unsafe_url')]]);
        }

        $secret = Str::random(40);
        $webhook = (new Webhook)->forceFill($data + [
            'organization_id' => $request->user()->organization_id,
            'secret' => $secret,
        ]);
        $webhook->save();
        AuditLog::record('webhook.created', $webhook);

        // The signing secret is shown once.
        return response()->json(['data' => $this->present($webhook), 'secret' => $secret], Response::HTTP_CREATED);
    }

    public function destroy(Request $request, int $webhook): Response
    {
        $this->requireAdmin($request);
        $model = Webhook::where('organization_id', $request->user()->organization_id)->findOrFail($webhook);
        AuditLog::record('webhook.deleted', $model);
        $model->delete();

        return response()->noContent();
    }

    private function present(Webhook $webhook): array
    {
        return [
            'id' => $webhook->id,
            'type' => $webhook->type,
            'host' => parse_url($webhook->url, PHP_URL_HOST), // the full URL is not echoed back
            'events' => $webhook->events,
            'last_status' => $webhook->last_status,
            'last_sent_at' => $webhook->last_sent_at?->toIso8601String(),
        ];
    }

    private function requireAdmin(Request $request): void
    {
        abort_unless($request->user()->isAdmin(), Response::HTTP_FORBIDDEN);
    }
}
