<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\AutomationRule;
use App\Models\Organization;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AutomationEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class AutomationRulesTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    private function rule(User $admin, string $trigger, array $conditions, array $actions): AutomationRule
    {
        $rule = new AutomationRule(['name' => 'Rule', 'trigger' => $trigger, 'conditions' => $conditions, 'actions' => $actions, 'is_active' => true]);
        $rule->forceFill(['organization_id' => $admin->organization_id, 'created_by' => $admin->id])->save();

        return $rule;
    }

    private function condition(string $field, string $value, string $operator = 'is'): array
    {
        return compact('field', 'operator', 'value');
    }

    private function action(string $type, mixed $value): array
    {
        return compact('type', 'value');
    }

    public function test_only_admins_manage_rules_of_their_own_organization(): void
    {
        $other = Organization::createWithSlug('Other');
        $theirs = $this->rule($this->member(User::ROLE_ADMIN, $other), 'ticket_updated', [], [$this->action('set_status', 'closed')]);

        Sanctum::actingAs($this->member(User::ROLE_AGENT));
        $this->getJson('/api/automation-rules')->assertForbidden();
        $this->postJson('/api/automation-rules', [])->assertForbidden();

        Sanctum::actingAs($this->member(User::ROLE_ADMIN));
        $this->getJson('/api/automation-rules')->assertOk()->assertJsonCount(0, 'data');
        $this->patchJson("/api/automation-rules/{$theirs->id}", ['is_active' => false])->assertNotFound();
        $this->deleteJson("/api/automation-rules/{$theirs->id}")->assertNotFound();

        $id = $this->postJson('/api/automation-rules', [
            'name' => 'Urgent billing',
            'trigger' => 'ticket_created',
            'conditions' => [$this->condition('category', 'billing')],
            'actions' => [$this->action('set_priority', 'urgent')],
        ])->assertCreated()->json('data.id');

        $this->patchJson("/api/automation-rules/{$id}", ['is_active' => false])->assertOk()->assertJsonPath('data.is_active', false);
        $this->deleteJson("/api/automation-rules/{$id}")->assertNoContent();

        // A rule without conditions applies to every ticket.
        $this->postJson('/api/automation-rules', [
            'name' => 'Everything',
            'trigger' => 'ticket_updated',
            'conditions' => [],
            'actions' => [$this->action('add_note', 'Seen')],
        ])->assertCreated()->assertJsonPath('data.conditions', []);
    }

    public function test_teams_and_agents_of_another_organization_are_rejected(): void
    {
        $other = Organization::createWithSlug('Other');
        $team = new Team(['name' => 'Theirs']);
        $team->forceFill(['organization_id' => $other->id])->save();
        $agent = $this->member(User::ROLE_AGENT, $other);

        Sanctum::actingAs($this->member(User::ROLE_ADMIN));
        $this->postJson('/api/automation-rules', [
            'name' => 'Leak',
            'trigger' => 'ticket_updated',
            'conditions' => [$this->condition('priority', 'x')],
            'actions' => [$this->action('assign_team', $team->id), $this->action('assign_agent', $agent->id)],
        ])->assertUnprocessable()->assertJsonValidationErrors(['conditions.0.value', 'actions.0.value', 'actions.1.value']);
    }

    public function test_matching_rules_run_after_creation_and_are_audited(): void
    {
        $admin = $this->member(User::ROLE_ADMIN);
        $agent = $this->member(User::ROLE_AGENT);
        $this->rule($admin, 'ticket_created', [
            $this->condition('title', 'PRINT', 'contains'),
            $this->condition('channel', 'web'),
        ], [$this->action('assign_agent', $agent->id), $this->action('add_note', 'Check the toner'), $this->action('set_priority', 'high')]);
        $this->rule($admin, 'ticket_created', [$this->condition('category', 'billing')], [$this->action('set_status', 'closed')]);
        $ticket = $this->ticketFor($this->member(User::ROLE_CUSTOMER));

        AutomationEngine::queue($ticket, 'ticket_created');

        $ticket->refresh();
        $this->assertSame($agent->id, $ticket->assignee_id);
        $this->assertSame('high', $ticket->priority);
        $this->assertTrue($ticket->priority_set_by_agent);
        $this->assertSame('open', $ticket->status);
        $this->assertDatabaseHas('ticket_replies', ['ticket_id' => $ticket->id, 'body' => 'Check the toner', 'is_internal' => true]);
        $this->assertSame(1, AuditLog::where('action', 'automation_rule.applied')->where('ticket_id', $ticket->id)->count());
    }

    public function test_rules_do_not_trigger_each_other_or_themselves(): void
    {
        $admin = $this->member(User::ROLE_ADMIN);
        $this->rule($admin, 'ticket_updated', [], [$this->action('add_note', 'updated'), $this->action('set_priority', 'urgent')]);
        $ticket = $this->ticketFor($this->member(User::ROLE_CUSTOMER));

        Sanctum::actingAs($this->member(User::ROLE_AGENT));
        $this->patchJson("/api/tickets/{$ticket->id}", ['status' => 'in_progress'])->assertOk();

        $this->assertSame('urgent', $ticket->fresh()->priority);
        $this->assertSame(1, $ticket->replies()->count());
    }

    public function test_a_customer_reply_triggers_rules_but_a_staff_reply_does_not(): void
    {
        $admin = $this->member(User::ROLE_ADMIN);
        $this->rule($admin, 'customer_replied', [$this->condition('status', 'resolved')], [$this->action('set_status', 'open')]);
        $customer = $this->member(User::ROLE_CUSTOMER);
        $ticket = $this->ticketFor($customer, ['status' => 'resolved']);

        Sanctum::actingAs($this->member(User::ROLE_AGENT));
        $this->postJson("/api/tickets/{$ticket->id}/replies", ['body' => 'Done'])->assertCreated();
        $this->assertSame('resolved', $ticket->fresh()->status);

        Sanctum::actingAs($customer);
        $this->postJson("/api/tickets/{$ticket->id}/replies", ['body' => 'Still broken'])->assertCreated();
        $this->assertSame('open', $ticket->fresh()->status);
    }

    public function test_nothing_is_queued_without_rules(): void
    {
        Queue::fake();
        $ticket = $this->ticketFor($this->member(User::ROLE_CUSTOMER));
        $ticket->forceFill(['status' => 'closed'])->save();
        AutomationEngine::queue(Ticket::find($ticket->id), 'ticket_created');

        Queue::assertNothingPushed();
    }
}
