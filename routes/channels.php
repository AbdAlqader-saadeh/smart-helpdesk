<?php

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('organizations.{organizationId}.staff', fn (User $user, int $organizationId): bool => $user->isStaff() && $user->organization_id === $organizationId);

Broadcast::channel('tickets.{ticketId}', function (User $user, int $ticketId): bool {
    $ticket = Ticket::find($ticketId);

    return $ticket !== null && $user->can('view', $ticket);
});
