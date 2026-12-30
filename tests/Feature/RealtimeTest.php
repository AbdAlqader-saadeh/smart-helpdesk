<?php

namespace Tests\Feature;

use App\Events\TicketActivity;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class RealtimeTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    public function test_internal_notes_are_announced_to_staff_only(): void
    {
        Queue::fake();
        $ticket = $this->ticketFor($this->member(User::ROLE_CUSTOMER));
        Event::fake([TicketActivity::class]);
        $ticket->replies()->forceCreate(['user_id' => $ticket->user_id, 'body' => 'n', 'is_internal' => true]);

        Event::assertDispatched(TicketActivity::class, fn (TicketActivity $event) => count($event->broadcastOn()) === 1
            && $event->broadcastOn()[0]->name === "private-organizations.{$ticket->organization_id}.staff");
    }

    public function test_only_people_who_may_see_a_ticket_may_listen_to_it(): void
    {
        Queue::fake();
        config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb' => [
            'driver' => 'reverb', 'key' => 'k', 'secret' => 's', 'app_id' => '1',
            'options' => ['host' => 'localhost', 'port' => 8080, 'scheme' => 'http'],
        ]]);
        require base_path('routes/channels.php'); // register on the reverb driver
        $owner = $this->member(User::ROLE_CUSTOMER);
        $ticket = $this->ticketFor($owner);
        $auth = fn (string $channel) => $this->postJson('/api/broadcasting/auth', ['socket_id' => '1.2', 'channel_name' => "private-{$channel}"]);

        Sanctum::actingAs($owner);
        $auth("tickets.{$ticket->id}")->assertOk();
        $auth("organizations.{$ticket->organization_id}.staff")->assertForbidden();

        foreach ([$this->member(User::ROLE_CUSTOMER), $this->member(User::ROLE_ADMIN, Organization::createWithSlug('Other'))] as $stranger) {
            Sanctum::actingAs($stranger);
            $auth("tickets.{$ticket->id}")->assertForbidden();
            $auth("organizations.{$ticket->organization_id}.staff")->assertForbidden();
        }
    }
}
