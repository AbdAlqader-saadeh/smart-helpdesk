<?php

namespace App\Services;

use App\Jobs\AnalyzeTicketJob;
use App\Jobs\GenerateTicketEmbeddingJob;
use App\Models\Channel;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/** Turns a message from any channel into a ticket or a reply on one. */
class InboundMessages
{
    private const NEW_TICKETS_PER_HOUR = 10;

    /**
     * @param  string  $from  email address, chat ID or phone number
     * @return Ticket|null null when the message is a duplicate or is refused
     */
    public function receive(Channel $channel, string $from, string $name, string $subject, string $text, string $messageId): ?Ticket
    {
        $text = Str::limit(trim($text), 4000, '');
        $subject = trim($subject);
        $from = Str::lower(trim($from));
        if ($text === '' || $from === '' || strlen($from) > 255) {
            return null;
        }

        return DB::transaction(function () use ($channel, $from, $name, $subject, $text, $messageId): ?Ticket {
            $isNew = DB::table('channel_messages')->insertOrIgnore([
                'channel_id' => $channel->id,
                'external_id' => hash('sha256', $messageId),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $user = $isNew ? $this->contact($channel, $from, $name) : null;
            if (! $user) {
                return null;
            }

            $ticket = $this->openTicket($channel, $user, $subject);
            if ($ticket) {
                $ticket->replies()->forceCreate(['user_id' => $user->id, 'body' => $text]);
                $ticket->touch();

                return $ticket;
            }

            // Every new ticket costs an AI analysis, so one sender cannot open them endlessly.
            if (! RateLimiter::attempt("inbound-new:{$channel->id}:{$from}", self::NEW_TICKETS_PER_HOUR, fn () => true, 3600)) {
                return null;
            }

            $ticket = new Ticket([
                'title' => Str::limit($subject !== '' ? $subject : Str::squish($text), 120),
                'description' => $text,
            ]);
            $ticket->forceFill([
                'user_id' => $user->id,
                'organization_id' => $channel->organization_id,
                'channel_id' => $channel->id,
                'status' => 'open',
                'priority' => 'medium',
            ])->save();

            AnalyzeTicketJob::dispatch($ticket)->afterCommit();
            GenerateTicketEmbeddingJob::dispatch($ticket)->afterCommit();

            return $ticket;
        });
    }

    /** The signed tag put in outgoing subjects, so only our thread can be replied to. */
    public static function threadTag(Ticket $ticket): string
    {
        return "[#{$ticket->id}-".substr(hash_hmac('sha256', "ticket:{$ticket->id}", config('app.key')), 0, 10).']';
    }

    private function openTicket(Channel $channel, User $user, string $subject): ?Ticket
    {
        $own = Ticket::where('organization_id', $channel->organization_id)->where('user_id', $user->id);
        $query = (clone $own)->whereNotIn('status', ['resolved', 'closed']);

        // Chats are one conversation; email threads by the tag in the subject.
        if (in_array($channel->type, ['telegram', 'whatsapp'], true)) {
            return $query->where('channel_id', $channel->id)->latest('id')->first();
        }

        if (preg_match('/\[#(\d+)-[0-9a-f]{10}\]/', $subject, $match) !== 1) {
            return null;
        }
        $ticket = (clone $own)->find((int) $match[1]);
        if (! $ticket || ! str_contains($subject, self::threadTag($ticket))) {
            return null;
        }

        // An old email thread of a merged ticket continues on the ticket it was merged into.
        return $query->find($ticket->merged_into_id ?? $ticket->id);
    }

    private function contact(Channel $channel, string $from, string $name): ?User
    {
        $userId = DB::table('channel_contacts')->where('channel_id', $channel->id)->where('external_id', $from)->value('user_id');

        $isEmail = in_array($channel->type, ['email', 'widget'], true);
        if ($isEmail && ! filter_var($from, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        $email = $isEmail ? $from : "{$channel->type}-".substr(hash('sha256', $from), 0, 20)."@channel-{$channel->id}.invalid";

        $user = $userId ? User::find($userId) : User::where('email', $email)->first();

        if ($user) {
            // A sender address can be forged, so it never acts as staff or crosses companies.
            if (! $user->isCustomer() || $user->organization_id !== $channel->organization_id || $user->deactivated_at) {
                return null;
            }
        } else {
            $user = new User(['name' => Str::limit(trim($name) ?: $from, 100, ''), 'email' => $email, 'password' => Str::random(40)]);
            $user->role = User::ROLE_CUSTOMER;
            $user->organization_id = $channel->organization_id;
            $user->save();
        }

        DB::table('channel_contacts')->insertOrIgnore([
            'channel_id' => $channel->id,
            'external_id' => $from,
            'user_id' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $user;
    }
}
