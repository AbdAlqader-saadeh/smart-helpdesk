<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class TicketAgentTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        config(['services.gemini.key' => 'test-key']);
    }

    private function toolCall(string $name, array|object $arguments, string $id): array
    {
        return ['type' => 'function_call', 'id' => $id, 'name' => $name, 'arguments' => $arguments];
    }

    private function fakeModel(array ...$turns): void
    {
        $sequence = Http::sequence();
        foreach ($turns as $steps) {
            $sequence->push(['status' => 'completed', 'steps' => $steps]);
        }
        Http::fake(['*/interactions' => $sequence]);
    }

    private function done(string $text = 'Done.'): array
    {
        return [['type' => 'model_output', 'content' => [['type' => 'text', 'text' => $text]]]];
    }

    public function test_proposals_change_nothing_until_a_person_approves_them_once(): void
    {
        $customer = $this->member(User::ROLE_CUSTOMER);
        $ticket = $this->ticketFor($customer);
        $agent = $this->member(User::ROLE_AGENT);
        $ticket->replies()->forceCreate(['user_id' => $agent->id, 'body' => 'SECRET-NOTE', 'is_internal' => true]);

        $this->fakeModel([
            ['type' => 'thought', 'signature' => 'sig-1'],
            $this->toolCall('find_similar_tickets', (object) [], 'c1'),
            $this->toolCall('propose_send_reply', ['body' => 'Please restart it.'], 'c2'),
            $this->toolCall('propose_set_priority', ['priority' => 'high'], 'c3'),
            $this->toolCall('propose_set_priority', ['priority' => 'nonsense'], 'c4'),
        ], $this->done('I suggest two changes.'));

        Sanctum::actingAs($agent);
        $response = $this->postJson("/api/tickets/{$ticket->id}/agent")->assertCreated()
            ->assertJsonCount(2, 'data.actions')
            ->assertJsonPath('data.summary', 'I suggest two changes.');

        $this->assertSame('medium', $ticket->fresh()->priority);
        $this->assertSame(1, $ticket->replies()->count());

        Http::assertSent(fn ($request) => ! str_contains($request->body(), 'SECRET-NOTE'));
        // The second request echoes the model's steps, thought signature and empty {} included.
        Http::assertSent(fn ($request) => str_contains($request->body(), '"signature":"sig-1"')
            && str_contains($request->body(), '"arguments":{}')
            && str_contains($request->body(), '"call_id":"c3"'));

        [$reply, $priority] = $response->json('data.actions');
        $url = "/api/tickets/{$ticket->id}/agent/actions";
        $this->postJson("{$url}/{$reply['id']}/approve", ['body' => 'Edited reply.'])->assertOk();
        $this->postJson("{$url}/{$reply['id']}/approve")->assertConflict();
        $this->postJson("{$url}/{$priority['id']}/reject")->assertOk();
        $this->postJson("{$url}/{$priority['id']}/approve")->assertConflict();

        $this->assertSame('medium', $ticket->fresh()->priority);
        $this->assertDatabaseHas('ticket_replies', ['body' => 'Edited reply.', 'user_id' => $agent->id, 'is_internal' => false]);
        $this->assertSame(2, $ticket->replies()->count());
    }

    public function test_customers_and_other_companies_cannot_use_the_agent(): void
    {
        $customer = $this->member(User::ROLE_CUSTOMER);
        $ticket = $this->ticketFor($customer);
        Http::fake();

        Sanctum::actingAs($customer);
        $this->postJson("/api/tickets/{$ticket->id}/agent")->assertForbidden();
        $this->getJson("/api/tickets/{$ticket->id}/agent")->assertForbidden();

        Sanctum::actingAs($this->member(User::ROLE_ADMIN, Organization::createWithSlug('Other')));
        $this->postJson("/api/tickets/{$ticket->id}/agent")->assertNotFound();

        Http::assertNothingSent();
    }

    public function test_an_ai_failure_is_reported_and_stores_nothing(): void
    {
        $ticket = $this->ticketFor($this->member(User::ROLE_CUSTOMER));
        Http::fake(['*' => Http::response([], 500)]);

        Sanctum::actingAs($this->member(User::ROLE_AGENT));
        $this->postJson("/api/tickets/{$ticket->id}/agent")->assertStatus(503);
        $this->assertDatabaseCount('ai_runs', 0);
    }
}
