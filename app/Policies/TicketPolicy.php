<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;
use App\Policies\Concerns\ChecksOrganization;

class TicketPolicy
{
    use ChecksOrganization;

    /**
     * Grant admins full access to ticket actions.
     */
    public function before(User $user, string $ability, mixed ...$arguments): ?bool
    {
        if ($this->crossesOrganization($user, $arguments)) {
            return false;
        }

        if ($user->isAdmin() && $ability !== 'rate') {
            return true;
        }

        return null;
    }

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAgent() || $user->isCustomer();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Ticket $ticket): bool
    {
        if ($user->isAgent()) {
            return true;
        }

        return $user->isCustomer() && (int) $ticket->user_id === (int) $user->id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isCustomer();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Ticket $ticket): bool
    {
        if ($user->isAgent()) {
            return true;
        }

        return $user->isCustomer() && (int) $ticket->user_id === (int) $user->id;
    }

    /**
     * Determine whether the user can view similar tickets.
     */
    public function viewSimilar(User $user, Ticket $ticket): bool
    {
        return $user->isAgent();
    }

    /**
     * Determine whether the user can summarize the ticket conversation.
     */
    public function summarize(User $user, Ticket $ticket): bool
    {
        return $user->isAgent();
    }

    /**
     * The agent reads internal data and proposes changes: staff only.
     */
    public function useAgent(User $user, Ticket $ticket): bool
    {
        return $user->isAgent();
    }

    /**
     * Tags, merging and seeing who else is viewing are staff tools.
     */
    public function useStaffTools(User $user, Ticket $ticket): bool
    {
        return $user->isAgent();
    }

    /**
     * Only the customer who opened a finished ticket may rate it, and only once.
     */
    public function rate(User $user, Ticket $ticket): bool
    {
        return $user->isCustomer()
            && (int) $ticket->user_id === (int) $user->id
            && in_array($ticket->status, ['resolved', 'closed'], true)
            && $ticket->csat_submitted_at === null
            && $ticket->merged_into_id === null;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Ticket $ticket): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Ticket $ticket): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Ticket $ticket): bool
    {
        return false;
    }
}
