<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class TeamAssignmentTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_admin_manages_teams_and_agents_can_only_read_them(): void
    {
        $admin = $this->member(User::ROLE_ADMIN);
        $agent = $this->member(User::ROLE_AGENT);

        Sanctum::actingAs($admin);
        $teamId = $this->postJson('/api/teams', ['name' => 'Billing'])->assertCreated()->json('data.id');
        $this->postJson('/api/teams', ['name' => 'Billing'])->assertUnprocessable();
        $this->postJson("/api/teams/{$teamId}/members", ['user_id' => $agent->id])
            ->assertOk()->assertJsonPath('data.members.0.id', $agent->id);

        Sanctum::actingAs($agent);
        $this->getJson('/api/teams')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/staff')->assertOk()->assertJsonCount(2, 'data');
        $this->postJson('/api/teams', ['name' => 'Nope'])->assertForbidden();
        $this->deleteJson("/api/teams/{$teamId}")->assertForbidden();

        Sanctum::actingAs($this->member(User::ROLE_CUSTOMER));
        $this->getJson('/api/teams')->assertForbidden();
        $this->getJson('/api/staff')->assertForbidden();
    }

    public function test_staff_assign_tickets_only_inside_their_organization(): void
    {
        $other = Organization::createWithSlug('Other');
        $customer = $this->member(User::ROLE_CUSTOMER);
        $agent = $this->member(User::ROLE_AGENT);
        $outsider = $this->member(User::ROLE_AGENT, $other);
        $ticket = $this->ticketFor($customer);

        $foreignTeam = new Team(['name' => 'Foreign']);
        $foreignTeam->forceFill(['organization_id' => $other->id])->save();

        Sanctum::actingAs($agent);
        $this->patchJson("/api/tickets/{$ticket->id}", ['assignee_id' => $agent->id])
            ->assertOk()->assertJsonPath('data.assignee.id', $agent->id);

        foreach ([['assignee_id' => $outsider->id], ['assignee_id' => $customer->id], ['team_id' => $foreignTeam->id]] as $payload) {
            $this->patchJson("/api/tickets/{$ticket->id}", $payload)->assertUnprocessable();
        }

        $this->patchJson("/api/tickets/{$ticket->id}", ['assignee_id' => null])->assertOk();
        $this->assertNull($ticket->fresh()->assignee_id);
    }

    public function test_customers_cannot_see_or_change_assignment(): void
    {
        $customer = $this->member(User::ROLE_CUSTOMER);
        $ticket = $this->ticketFor($customer);

        Sanctum::actingAs($customer);
        $this->patchJson("/api/tickets/{$ticket->id}", ['assignee_id' => null])->assertUnprocessable();
        $this->getJson("/api/tickets/{$ticket->id}")
            ->assertOk()
            ->assertJsonMissingPath('data.assignee_id')
            ->assertJsonMissingPath('data.team_id');
    }
}
