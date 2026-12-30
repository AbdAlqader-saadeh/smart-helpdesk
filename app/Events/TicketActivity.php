<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * "Something changed on this ticket." Carries only the ID: the browser then asks the
 * API, so the usual authorization decides what each person sees.
 */
class TicketActivity implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public int $ticketId,
        private readonly int $organizationId,
        private readonly bool $staffOnly = false,
    ) {}

    /** @return list<PrivateChannel> */
    public function broadcastOn(): array
    {
        $staff = new PrivateChannel("organizations.{$this->organizationId}.staff");

        // Even the timing of an internal note is not for the customer.
        return $this->staffOnly ? [$staff] : [$staff, new PrivateChannel("tickets.{$this->ticketId}")];
    }

    public function broadcastAs(): string
    {
        return 'ticket.activity';
    }

    /** Without a websocket server there is nobody to tell. */
    public function broadcastWhen(): bool
    {
        return config('broadcasting.default') === 'reverb';
    }
}
