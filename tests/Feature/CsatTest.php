<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class CsatTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_the_owner_rates_a_finished_ticket_once(): void
    {
        $owner = $this->member(User::ROLE_CUSTOMER);
        $ticket = $this->ticketFor($owner);
        $url = "/api/tickets/{$ticket->id}/rating";

        Sanctum::actingAs($owner);
        $this->postJson($url, ['rating' => 5])->assertForbidden(); // still open

        $ticket->forceFill(['status' => 'resolved'])->save(); // status is not mass assignable
        $this->postJson($url, ['rating' => 6])->assertUnprocessable();
        $this->postJson($url, ['rating' => 4, 'comment' => 'Fast'])->assertOk()->assertJsonPath('data.csat.rating', 4);
        $this->postJson($url, ['rating' => 1])->assertForbidden(); // already rated

        Sanctum::actingAs($this->member(User::ROLE_ADMIN));
        $this->getJson('/api/tickets/stats')->assertJsonPath('data.csat.average', 4)->assertJsonPath('data.csat.count', 1);
    }

    public function test_nobody_else_can_rate_and_customers_get_no_average(): void
    {
        $owner = $this->member(User::ROLE_CUSTOMER);
        $ticket = $this->ticketFor($owner, ['status' => 'closed']);

        foreach ([User::ROLE_CUSTOMER, User::ROLE_AGENT, User::ROLE_ADMIN] as $role) {
            Sanctum::actingAs($this->member($role));
            $this->postJson("/api/tickets/{$ticket->id}/rating", ['rating' => 5])->assertForbidden();
        }

        Sanctum::actingAs($owner);
        $this->getJson('/api/tickets/stats')->assertJsonMissingPath('data.csat');
    }
}
