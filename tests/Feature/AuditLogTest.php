<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_changes_are_recorded_with_the_actor_and_without_ticket_text(): void
    {
        $agent = $this->member(User::ROLE_AGENT);
        $ticket = $this->ticketFor($this->member(User::ROLE_CUSTOMER), ['description' => 'secret words']);

        Sanctum::actingAs($agent);
        $this->patchJson("/api/tickets/{$ticket->id}", ['status' => 'in_progress'])->assertOk();

        $this->getJson("/api/tickets/{$ticket->id}/history")
            ->assertOk()
            ->assertJsonPath('data.0.action', 'ticket.updated')
            ->assertJsonPath('data.0.user.id', $agent->id)
            ->assertJsonPath('data.0.changes.status.from', 'open')
            ->assertJsonPath('data.0.changes.status.to', 'in_progress')
            ->assertDontSee('secret words');
    }

    public function test_only_admins_read_the_log_and_only_their_own_organization(): void
    {
        $other = Organization::createWithSlug('Other');
        $this->ticketFor($this->member(User::ROLE_CUSTOMER, $other));
        $customer = $this->member(User::ROLE_CUSTOMER);
        $ticket = $this->ticketFor($customer);

        Sanctum::actingAs($this->member(User::ROLE_ADMIN));
        $this->getJson('/api/audit-logs')->assertOk()->assertJsonCount(1, 'data');

        Sanctum::actingAs($this->member(User::ROLE_AGENT));
        $this->getJson('/api/audit-logs')->assertForbidden();

        Sanctum::actingAs($customer);
        $this->getJson('/api/audit-logs')->assertForbidden();
        $this->getJson("/api/tickets/{$ticket->id}/history")->assertForbidden();
    }

    public function test_history_survives_deletion_and_entries_cannot_be_altered(): void
    {
        $ticket = $this->ticketFor($this->member(User::ROLE_CUSTOMER));
        Sanctum::actingAs($this->member(User::ROLE_ADMIN));
        $this->deleteJson("/api/tickets/{$ticket->id}")->assertNoContent();

        $entry = AuditLog::query()->where('action', 'ticket.deleted')->firstOrFail();
        $this->assertFalse($entry->delete());
        $this->assertFalse($entry->forceFill(['action' => 'x'])->save());
        $this->assertDatabaseHas('audit_logs', ['id' => $entry->id, 'action' => 'ticket.deleted']);
    }
}
