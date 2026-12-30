<?php

namespace App\Jobs;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\HighPriorityTicketNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Throwable;

class SendHighPriorityTicketNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * Seconds to wait before retrying the job.
     *
     * @var list<int>
     */
    public array $backoff = [10, 30, 60];

    public int $timeout = 60;

    public bool $deleteWhenMissingModels = true;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Ticket $ticket,
    ) {}

    /**
     * Execute the job.
     *
     * @throws RuntimeException
     */
    public function handle(): void
    {
        if (! in_array($this->ticket->priority, ['high', 'urgent'], true)) {
            return;
        }

        $notification = (new HighPriorityTicketNotification($this->ticket))
            ->locale(HighPriorityTicketNotification::localeFor($this->ticket));
        $errors = [];

        $recipients = User::query()
            ->where('organization_id', $this->ticket->organization_id)
            ->whereIn('role', [User::ROLE_AGENT, User::ROLE_ADMIN])
            ->whereNull('deactivated_at')
            ->get();

        // A retried job keeps its uuid, so a Telegram failure does not send the email again.
        $uuid = $this->job?->uuid();
        $mailSentKey = $uuid ? "alert_mail_sent:{$uuid}" : null;

        if ($mailSentKey !== null && Cache::has($mailSentKey)) {
            // Email already delivered on an earlier attempt.
        } elseif ($recipients->isNotEmpty()) {
            try {
                Notification::send($recipients, $notification);

                if ($mailSentKey !== null) {
                    Cache::put($mailSentKey, true, now()->addDay());
                }
            } catch (Throwable $exception) {
                $errors[] = 'Email: '.$exception->getMessage();
            }
        } else {
            Log::warning('Skipping high-priority email notification because no agent or admin users were found.', [
                'ticket_id' => $this->ticket->id,
            ]);
        }

        $botToken = trim((string) config('services.telegram.bot_token', ''));
        $chatId = $this->ticket->organization?->alertChatId() ?? '';

        if ($botToken !== '' && $chatId !== '') {
            try {
                Notification::route('telegram', $chatId)->notify($notification);
            } catch (Throwable $exception) {
                $errors[] = 'Telegram: '.$exception->getMessage();
            }
        } else {
            Log::warning('Skipping high-priority Telegram notification because bot token or chat ID is not configured.', [
                'ticket_id' => $this->ticket->id,
            ]);
        }

        if ($errors !== []) {
            throw new RuntimeException(implode(' | ', $errors));
        }
    }

    /**
     * Handle a job failure after retries are exhausted.
     */
    public function failed(?Throwable $exception): void
    {
        Log::error('Failed to send high-priority ticket notification.', [
            'ticket_id' => $this->ticket->id,
            'exception' => $exception?->getMessage(),
        ]);
    }
}
