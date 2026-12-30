<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;

class TicketReplyPolicy
{
    /**
     * Grant admins full access to ticket reply actions.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    /**
     * Determine whether the user can view replies for the given ticket.
     */
    public function viewAny(User $user, Ticket $ticket): bool
    {
        if ($user->isAgent()) {
            return true;
        }

        return $user->isCustomer() && (int) $ticket->user_id === (int) $user->id;
    }

    /**
     * Determine whether the user can view the reply.
     */
    public function view(User $user, TicketReply $reply): bool
    {
        if ($user->isAgent()) {
            return true;
        }

        return $user->isCustomer() && (int) $reply->ticket->user_id === (int) $user->id;
    }

    /**
     * Determine whether the user can create a reply on the given ticket.
     */
    public function create(User $user, Ticket $ticket): bool
    {
        if ($user->isAgent()) {
            return true;
        }

        return $user->isCustomer() && (int) $ticket->user_id === (int) $user->id;
    }

    /**
     * Replies are immutable for non-admins to preserve conversation history.
     */
    public function update(User $user, TicketReply $reply): bool
    {
        return false;
    }

    /**
     * Only admins (via before) may delete replies.
     */
    public function delete(User $user, TicketReply $reply): bool
    {
        return false;
    }
}
