<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Services\InboundMessages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Public endpoints that providers call. The secret URL identifies the company. */
class InboundController extends Controller
{
    /** WhatsApp asks once, when the webhook is registered. */
    public function verify(Request $request, string $token): Response
    {
        $channel = Channel::findByToken($token);
        abort_unless($channel?->type === 'whatsapp', Response::HTTP_NOT_FOUND);
        abort_unless(hash_equals($channel->credentials['verify_token'], (string) $request->query('hub_verify_token')), Response::HTTP_FORBIDDEN);

        return response((string) $request->query('hub_challenge'), 200, ['Content-Type' => 'text/plain']);
    }

    public function receive(Request $request, string $token, InboundMessages $inbound): JsonResponse
    {
        $channel = Channel::findByToken($token);
        // The widget key is public, so it must not open this door.
        abort_unless($channel && $channel->type !== 'widget', Response::HTTP_NOT_FOUND);

        match ($channel->type) {
            'email' => $this->email($request, $channel, $inbound),
            'telegram' => $this->telegram($request, $channel, $inbound),
            'whatsapp' => $this->whatsapp($request, $channel, $inbound),
        };

        // Always 200 once authenticated, so providers do not retry refused messages.
        return response()->json(['ok' => true]);
    }

    /** Accepts {from, from_name, subject, text, message_id} or Postmark's field names. */
    private function email(Request $request, Channel $channel, InboundMessages $inbound): void
    {
        $get = fn (string ...$keys): string => (string) collect($keys)
            ->map(fn (string $key) => $request->input($key))->first(fn ($value) => is_string($value) && $value !== '');

        $from = $get('from', 'From');
        $subject = $get('subject', 'Subject');
        $text = $get('text', 'TextBody');

        $inbound->receive($channel, $from, $get('from_name', 'FromName'), $subject, $text,
            $get('message_id', 'MessageID') ?: hash('sha256', "{$from}\n{$subject}\n{$text}"));
    }

    private function telegram(Request $request, Channel $channel, InboundMessages $inbound): void
    {
        abort_unless(hash_equals($channel->credentials['secret'], (string) $request->header('X-Telegram-Bot-Api-Secret-Token')), Response::HTTP_FORBIDDEN);

        $message = $request->input('message');
        // Private chats only: in a group, one person's ticket would be visible to all.
        if (! is_array($message) || ($message['chat']['type'] ?? null) !== 'private' || ! is_string($message['text'] ?? null)) {
            return;
        }

        $inbound->receive($channel, (string) $message['chat']['id'],
            trim(($message['from']['first_name'] ?? '').' '.($message['from']['last_name'] ?? '')),
            '', $message['text'], 'update:'.$request->input('update_id'));
    }

    private function whatsapp(Request $request, Channel $channel, InboundMessages $inbound): void
    {
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $channel->credentials['app_secret']);
        abort_unless(hash_equals($expected, (string) $request->header('X-Hub-Signature-256')), Response::HTTP_FORBIDDEN);

        foreach ((array) $request->input('entry') as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $names = collect($change['value']['contacts'] ?? [])->pluck('profile.name', 'wa_id');

                foreach ($change['value']['messages'] ?? [] as $message) {
                    if (($message['type'] ?? null) === 'text') {
                        $inbound->receive($channel, (string) $message['from'], (string) ($names[$message['from']] ?? ''),
                            '', (string) $message['text']['body'], (string) $message['id']);
                    }
                }
            }
        }
    }
}
