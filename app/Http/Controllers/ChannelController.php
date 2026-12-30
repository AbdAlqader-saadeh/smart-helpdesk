<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Channel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class ChannelController extends Controller
{
    private const FIELDS = [
        'email' => [],
        'widget' => [],
        'telegram' => ['bot_token' => 'regex:/^\d+:[A-Za-z0-9_-]+$/'],
        'whatsapp' => ['phone_number_id' => 'regex:/^\d+$/', 'access_token' => 'string', 'app_secret' => 'string'],
    ];

    public function index(Request $request): JsonResponse
    {
        $this->requireAdmin($request);

        return response()->json(['data' => Channel::where('organization_id', $request->user()->organization_id)->pluck('type')]);
    }

    /** Connect a channel. Connecting again issues a new address and retires the old one. */
    public function update(Request $request, string $type): JsonResponse
    {
        $this->requireAdmin($request);
        abort_unless(isset(self::FIELDS[$type]), Response::HTTP_NOT_FOUND);

        $credentials = $request->validate(collect(self::FIELDS[$type])
            ->map(fn (string $rule): array => ['required', 'max:600', $rule])->all());
        if ($type === 'telegram') {
            $credentials['secret'] = Str::random(40);
        }
        if ($type === 'whatsapp') {
            $credentials['verify_token'] = Str::random(32);
        }

        $token = Str::random(40);
        $channel = Channel::where('organization_id', $request->user()->organization_id)->where('type', $type)->first() ?? new Channel;
        $channel->forceFill([
            'organization_id' => $request->user()->organization_id,
            'type' => $type,
            'token_hash' => hash('sha256', $token),
            'credentials' => $credentials ?: null,
        ])->save();
        AuditLog::record('channel.connected', $channel, ['type' => $type]);

        $url = $type === 'widget' ? url("/widget.js?key={$token}") : url("/api/inbound/{$token}");

        return response()->json([
            'url' => $url, // shown once; only its hash is stored
            'verify_token' => $credentials['verify_token'] ?? null,
            'telegram_registered' => $type === 'telegram' ? $this->registerTelegram($credentials, $url) : null,
        ]);
    }

    public function destroy(Request $request, string $type): Response
    {
        $this->requireAdmin($request);
        $channel = Channel::where('organization_id', $request->user()->organization_id)->where('type', $type)->firstOrFail();
        AuditLog::record('channel.disconnected', $channel, ['type' => $type]);
        $channel->delete();

        return response()->noContent();
    }

    /** Telegram only calls HTTPS addresses, so this is skipped on a local machine. */
    private function registerTelegram(array $credentials, string $url): bool
    {
        if (! str_starts_with($url, 'https://')) {
            return false;
        }

        try {
            return Http::timeout(15)->post(
                rtrim(config('services.telegram.base_url'), '/')."/bot{$credentials['bot_token']}/setWebhook",
                ['url' => $url, 'secret_token' => $credentials['secret']],
            )->successful();
        } catch (Throwable) {
            return false; // not reported: the message would contain the bot token
        }
    }

    private function requireAdmin(Request $request): void
    {
        abort_unless($request->user()->isAdmin(), Response::HTTP_FORBIDDEN);
    }
}
