<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Notifications\Channels\TelegramChannel;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class HighPriorityTicketNotification extends Notification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(
        public Ticket $ticket,
    ) {}

    /**
     * Detect the appropriate notification locale from active app locale or ticket script.
     */
    public static function localeFor(Ticket $ticket): string
    {
        if (app()->getLocale() === 'ar') {
            return 'ar';
        }

        $sample = "{$ticket->title} {$ticket->description}";
        if (preg_match('/\p{Arabic}/u', $sample) === 1) {
            return 'ar';
        }

        return 'en';
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        if ($notifiable instanceof AnonymousNotifiable) {
            return [TelegramChannel::class];
        }

        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $locale = $this->resolveLocale();
        $priorityKey = "messages.priority_{$this->ticket->priority}";
        $statusKey = "messages.status_{$this->ticket->status}";

        $priorityLabel = trans($priorityKey, [], $locale);
        $statusLabel = trans($statusKey, [], $locale);
        $categoryLabel = $this->ticket->category
            ? Ticket::categoryLabel($this->ticket->category, $locale)
            : trans('messages.uncategorized', [], $locale);
        $priorityUpper = strtoupper((string) $this->ticket->priority);

        $subject = trans('messages.email_subject', [
            'priority_upper' => $priorityUpper,
            'id' => $this->ticket->id,
            'title' => $this->ticket->title,
        ], $locale);

        $suggestedReplyExcerpt = is_string($this->ticket->suggested_reply) && trim($this->ticket->suggested_reply) !== ''
            ? Str::limit($this->ticket->suggested_reply, 500)
            : '';

        return (new MailMessage)
            ->subject($subject)
            ->view(
                ['html' => 'emails.high-priority-ticket', 'text' => 'emails.high-priority-ticket-text'],
                [
                    'locale' => $locale,
                    'subject' => $subject,
                    'ticket' => $this->ticket,
                    'priorityLabel' => $priorityLabel,
                    'statusLabel' => $statusLabel,
                    'categoryLabel' => $categoryLabel,
                    'descriptionExcerpt' => Str::limit($this->ticket->description, 500),
                    'suggestedReplyExcerpt' => $suggestedReplyExcerpt,
                ],
            );
    }

    /**
     * Get the Telegram plain-text representation without sensitive ticket content or PII.
     */
    public function toTelegram(object $notifiable): string
    {
        $locale = $this->resolveLocale();
        $priorityUpper = strtoupper((string) $this->ticket->priority);
        $priorityLabel = trans("messages.priority_{$this->ticket->priority}", [], $locale);
        $statusLabel = trans("messages.status_{$this->ticket->status}", [], $locale);
        $categoryLabel = $this->ticket->category
            ? Ticket::categoryLabel($this->ticket->category, $locale)
            : trans('messages.uncategorized', [], $locale);

        $lines = [
            trans('messages.telegram_alert_header', [
                'priority_upper' => $priorityUpper,
                'id' => $this->ticket->id,
            ], $locale),
        ];

        if ($locale === 'ar') {
            $lines[] = trans('messages.telegram_priority', ['priority' => $priorityLabel], $locale);
        }

        $lines[] = trans('messages.telegram_category', ['category' => $categoryLabel], $locale);
        $lines[] = trans('messages.telegram_status', ['status' => $statusLabel], $locale);
        $lines[] = trans('messages.telegram_action', [], $locale);

        return implode("\n", $lines);
    }

    private function resolveLocale(): string
    {
        if (is_string($this->locale) && in_array($this->locale, ['en', 'ar'], true)) {
            return $this->locale;
        }

        return app()->getLocale() === 'ar' ? 'ar' : 'en';
    }
}
