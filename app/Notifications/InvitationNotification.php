<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvitationNotification extends Notification
{
    public function __construct(private readonly string $url, private readonly string $organization) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('messages.invite_subject', ['company' => $this->organization]))
            ->line(__('messages.invite_line', ['company' => $this->organization]))
            ->action(__('messages.invite_action'), $this->url);
    }
}
