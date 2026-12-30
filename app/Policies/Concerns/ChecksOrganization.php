<?php

namespace App\Policies\Concerns;

use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

trait ChecksOrganization
{
    /**
     * Second line of defence behind route binding: no role, admin included,
     * may act on another organization's record.
     *
     * @param  array<int, mixed>  $arguments
     */
    protected function crossesOrganization(User $user, array $arguments): bool
    {
        foreach ($arguments as $argument) {
            if ($argument instanceof TicketReply) {
                $argument = $argument->ticket;
            }

            if ($argument instanceof Model && (int) $argument->organization_id !== (int) $user->organization_id) {
                return true;
            }
        }

        return false;
    }
}
