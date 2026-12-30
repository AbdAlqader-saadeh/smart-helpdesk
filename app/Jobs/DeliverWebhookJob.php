<?php

namespace App\Jobs;

use App\Models\Webhook;
use App\Support\SafeUrl;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DeliverWebhookJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 300];

    public function __construct(public int $webhookId, public array $payload) {}

    public function handle(): void
    {
        $webhook = Webhook::find($this->webhookId);
        if (! $webhook) {
            return;
        }

        $options = SafeUrl::options($webhook->url);
        if ($options === null) {
            $webhook->forceFill(['last_status' => 0, 'last_sent_at' => now()])->save();

            return; // Retrying an unsafe address cannot help.
        }

        $body = json_encode(
            $webhook->type === 'slack' ? ['text' => $this->slackText()] : $this->payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        );
        $timestamp = (string) now()->timestamp;

        $response = Http::withHeaders([
            'X-Relay-Timestamp' => $timestamp,
            'X-Relay-Signature' => 'sha256='.hash_hmac('sha256', "{$timestamp}.{$body}", $webhook->secret),
        ])
            ->withOptions(['allow_redirects' => false, 'curl' => $options])
            ->timeout(10)
            ->withBody($body, 'application/json')
            ->post($webhook->url);

        $webhook->forceFill(['last_status' => $response->status(), 'last_sent_at' => now()])->save();

        if (! $response->successful()) {
            // The message must not contain the URL: for Slack it is a secret.
            throw new RuntimeException("Webhook {$webhook->id} answered {$response->status()}.");
        }
    }

    private function slackText(): string
    {
        $ticket = $this->payload['ticket'];
        // Slack reads <...> as links and mentions; customer text must stay text.
        $title = str_replace(['&', '<', '>'], ['&amp;', '&lt;', '&gt;'], $ticket['title']);

        return "*{$this->payload['event']}* #{$ticket['id']} {$title}\n{$ticket['status']} · {$ticket['priority']}";
    }
}
