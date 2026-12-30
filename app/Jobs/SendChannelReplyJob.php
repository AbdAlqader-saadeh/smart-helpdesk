<?php

namespace App\Jobs;

use App\Models\Channel;
use App\Models\TicketReply;
use App\Services\InboundMessages;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

/** Delivers a staff reply back through the channel the ticket came from. */
class SendChannelReplyJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 300];

    public function __construct(public int $replyId) {}

    public function handle(): void
    {
        $reply = TicketReply::with('ticket.user')->find($this->replyId);
        $ticket = $reply?->ticket;
        $channel = $ticket?->channel_id ? Channel::find($ticket->channel_id) : null;
        if (! $channel || $reply->is_internal) {
            return;
        }

        if (in_array($channel->type, ['email', 'widget'], true)) {
            Mail::raw($reply->body, function (Message $message) use ($ticket): void {
                $message->to($ticket->user->email)->subject("Re: {$ticket->title} ".InboundMessages::threadTag($ticket));
            });

            return;
        }

        $to = DB::table('channel_contacts')->where('channel_id', $channel->id)->where('user_id', $ticket->user_id)->value('external_id');
        if ($to === null) {
            return;
        }
        $credentials = $channel->credentials;

        $response = $channel->type === 'telegram'
            ? Http::timeout(15)->post(
                rtrim(config('services.telegram.base_url'), '/')."/bot{$credentials['bot_token']}/sendMessage",
                ['chat_id' => $to, 'text' => $reply->body],
            )
            : Http::timeout(15)->withToken($credentials['access_token'])->post(
                rtrim(config('services.whatsapp.base_url'), '/')."/{$credentials['phone_number_id']}/messages",
                ['messaging_product' => 'whatsapp', 'to' => $to, 'type' => 'text', 'text' => ['body' => $reply->body]],
            );

        if (! $response->successful()) {
            // Never put the request URL in the message: it contains the bot token.
            throw new RuntimeException("Channel reply {$reply->id} failed with status {$response->status()}.");
        }
    }
}
