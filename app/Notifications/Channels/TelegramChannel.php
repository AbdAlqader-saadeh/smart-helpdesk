<?php

namespace App\Notifications\Channels;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TelegramChannel
{
    /**
     * Send the given notification via the Telegram Bot API.
     *
     * @throws RuntimeException
     */
    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toTelegram')) {
            throw new RuntimeException('Notification is missing the toTelegram method.');
        }

        $botToken = trim((string) config('services.telegram.bot_token', ''));
        $chatId = $notifiable->routeNotificationFor('telegram', $notification);
        $chatId = is_string($chatId) || is_int($chatId) ? trim((string) $chatId) : trim((string) config('services.telegram.chat_id', ''));

        if ($botToken === '' || $chatId === '') {
            throw new RuntimeException('Telegram bot token or chat ID is not configured.');
        }

        $previousLocale = app()->getLocale();
        if (is_string($notification->locale) && in_array($notification->locale, ['en', 'ar'], true)) {
            app()->setLocale($notification->locale);
        }

        try {
            $message = $notification->toTelegram($notifiable);
        } finally {
            app()->setLocale($previousLocale);
        }
        $text = is_array($message) ? trim((string) ($message['text'] ?? '')) : trim((string) $message);

        if ($text === '') {
            throw new RuntimeException('Telegram notification message cannot be empty.');
        }

        $baseUrl = rtrim((string) config('services.telegram.base_url', 'https://api.telegram.org'), '/');
        $timeout = (int) config('services.telegram.timeout', 15);

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout($timeout)
                ->post("{$baseUrl}/bot{$botToken}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $text,
                ]);
        } catch (ConnectionException) {
            // Do not chain the underlying exception because its message may include the bot token URL.
            throw new RuntimeException('Failed to connect to the Telegram API.');
        }

        if ($response->failed() || $response->json('ok') !== true) {
            throw new RuntimeException("Telegram API request failed with status {$response->status()}.");
        }
    }
}
