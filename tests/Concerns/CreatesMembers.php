<?php

namespace Tests\Concerns;

use App\Models\Organization;
use App\Models\Ticket;
use App\Models\User;

trait CreatesMembers
{
    protected function member(string $role, ?Organization $organization = null): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'role' => $role,
            'organization_id' => ($organization ?? Organization::default())->id,
        ])->save();

        return $user;
    }

    protected function ticketFor(User $owner, array $attributes = []): Ticket
    {
        $ticket = new Ticket(['title' => 'Printer', 'description' => 'It is broken']);
        $ticket->forceFill(array_merge([
            'user_id' => $owner->id,
            'status' => 'open',
            'priority' => 'medium',
        ], $attributes))->save();

        return $ticket;
    }
}
