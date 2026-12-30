<?php

namespace Tests\Feature;

use App\Jobs\SendHighPriorityTicketNotificationJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class SlaTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        $this->freezeSecond();
    }

    public function test_deadlines_follow_priority_from_the_creation_time(): void
    {
        $ticket = $this->ticketFor($this->member(User::ROLE_CUSTOMER), ['priority' => 'medium']);
        $this->assertEquals(now()->addDay(), $ticket->first_response_due_at);

        $this->travel(30)->minutes();
        $ticket->forceFill(['priority' => 'urgent'])->save();

        $this->assertEquals($ticket->created_at->addHour(), $ticket->first_response_due_at);
    }

    public function test_first_staff_reply_and_resolution_are_recorded(): void
    {
        $customer = $this->member(User::ROLE_CUSTOMER);
        $ticket = $this->ticketFor($customer);

        Sanctum::actingAs($customer);
        $this->postJson("/api/tickets/{$ticket->id}/replies", ['body' => 'any news?'])->assertCreated();
        $this->assertNull($ticket->fresh()->first_responded_at);

        Sanctum::actingAs($this->member(User::ROLE_AGENT));
        $this->postJson("/api/tickets/{$ticket->id}/replies", ['body' => 'on it'])->assertCreated();
        $this->assertEquals(now(), $ticket->fresh()->first_responded_at);

        $this->patchJson("/api/tickets/{$ticket->id}", ['status' => 'resolved'])->assertOk();
        $this->assertNotNull($ticket->fresh()->resolved_at);

        $this->patchJson("/api/tickets/{$ticket->id}", ['status' => 'open'])->assertOk();
        $this->assertNull($ticket->fresh()->resolved_at);
    }

    public function test_check_command_marks_breaches_and_escalates_once(): void
    {
        $customer = $this->member(User::ROLE_CUSTOMER);
        $overdue = $this->ticketFor($customer, ['priority' => 'medium']);
        $locked = $this->ticketFor($customer, ['priority' => 'medium', 'priority_set_by_agent' => true]);
        $deadline = $overdue->resolution_due_at;

        $this->travel(4)->days();
        $this->artisan('tickets:check-sla')->assertSuccessful();
        $this->artisan('tickets:check-sla')->assertSuccessful();

        $overdue->refresh();
        $this->assertNotNull($overdue->response_breached_at);
        $this->assertNotNull($overdue->resolution_breached_at);
        $this->assertSame('high', $overdue->priority);
        $this->assertEquals($deadline, $overdue->resolution_due_at);
        $this->assertSame('medium', $locked->fresh()->priority);
        Queue::assertPushed(SendHighPriorityTicketNotificationJob::class, 1);
    }

    public function test_sla_fields_are_staff_only(): void
    {
        $customer = $this->member(User::ROLE_CUSTOMER);
        $ticket = $this->ticketFor($customer);

        Sanctum::actingAs($customer);
        $this->getJson("/api/tickets/{$ticket->id}")->assertOk()->assertJsonMissingPath('data.sla');

        Sanctum::actingAs($this->member(User::ROLE_AGENT));
        $this->getJson("/api/tickets/{$ticket->id}")->assertOk()->assertJsonStructure(['data' => ['sla' => ['resolution_due_at']]]);
    }
}
