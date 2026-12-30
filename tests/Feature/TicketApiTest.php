<?php

namespace Tests\Feature;

use App\Jobs\AnalyzeTicketJob;
use App\Jobs\GenerateTicketEmbeddingJob;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TicketApiTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    private function createTicket(User $owner, array $attributes = [], ?array $embedding = null): Ticket
    {
        $ticket = Ticket::forceCreate(array_merge([
            'user_id' => $owner->id,
            'title' => 'Sample ticket',
            'description' => 'Sample description',
            'status' => 'open',
            'priority' => 'medium',
            'category' => 'general',
            'suggested_reply' => 'Internal draft reply.',
        ], $attributes));

        if ($embedding !== null) {
            $ticket->forceFill(['embedding' => $embedding])->save();
        }

        return $ticket;
    }

    public function test_ticket_routes_require_authentication(): void
    {
        $owner = $this->createUserWithRole(User::ROLE_CUSTOMER);
        $ticket = $this->createTicket($owner);

        $this->getJson('/api/tickets')->assertUnauthorized();
        $this->postJson('/api/tickets', ['title' => 'A', 'description' => 'B'])->assertUnauthorized();
        $this->getJson("/api/tickets/{$ticket->id}")->assertUnauthorized();
        $this->patchJson("/api/tickets/{$ticket->id}", ['title' => 'C'])->assertUnauthorized();
        $this->deleteJson("/api/tickets/{$ticket->id}")->assertUnauthorized();
        $this->getJson("/api/tickets/{$ticket->id}/similar")->assertUnauthorized();
    }

    public function test_customer_sees_only_own_tickets_without_suggested_reply_or_embedding(): void
    {
        $customer = $this->createUserWithRole(User::ROLE_CUSTOMER);
        $other = $this->createUserWithRole(User::ROLE_CUSTOMER);

        $ownTicket = $this->createTicket($customer, ['title' => 'My ticket'], [0.6, 0.8, 0.0]);
        $otherTicket = $this->createTicket($other, ['title' => 'Other ticket'], [0.8, 0.6, 0.0]);

        Sanctum::actingAs($customer);

        $this->getJson('/api/tickets')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownTicket->id)
            ->assertJsonMissingPath('data.0.suggested_reply')
            ->assertJsonMissingPath('data.0.embedding')
            ->assertJsonStructure(['data', 'links', 'meta']);

        $this->getJson("/api/tickets/{$ownTicket->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $ownTicket->id)
            ->assertJsonMissingPath('data.suggested_reply')
            ->assertJsonMissingPath('data.embedding');

        $this->getJson("/api/tickets/{$otherTicket->id}")->assertForbidden();
    }

    public function test_customer_can_create_ticket_and_dispatches_jobs_after_commit(): void
    {
        Queue::fake();
        $customer = $this->createUserWithRole(User::ROLE_CUSTOMER);
        $other = $this->createUserWithRole(User::ROLE_CUSTOMER);

        Sanctum::actingAs($customer);

        $response = $this->postJson('/api/tickets', [
            'title' => 'Cannot login',
            'description' => 'Getting 500 error on sign-in.',
            'category' => 'account',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user_id', $customer->id)
            ->assertJsonPath('data.title', 'Cannot login')
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.priority', 'medium')
            ->assertJsonPath('data.category', 'account')
            ->assertJsonMissingPath('data.suggested_reply')
            ->assertJsonMissingPath('data.embedding');

        $ticketId = $response->json('data.id');
        $this->assertDatabaseHas('tickets', [
            'id' => $ticketId,
            'user_id' => $customer->id,
            'suggested_reply' => null,
        ]);

        // Spoofed protected fields are explicitly rejected with 422.
        $this->postJson('/api/tickets', [
            'user_id' => $other->id,
            'title' => 'Spoof attempt',
            'description' => 'Trying to spoof owner and reply.',
            'suggested_reply' => 'Spoofed reply',
            'role' => User::ROLE_ADMIN,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['user_id', 'suggested_reply', 'role']);

        Queue::assertPushed(AnalyzeTicketJob::class, fn (AnalyzeTicketJob $job): bool => $job->ticket->id === $ticketId && $job->afterCommit === true);
        Queue::assertPushed(GenerateTicketEmbeddingJob::class, fn (GenerateTicketEmbeddingJob $job): bool => $job->ticket->id === $ticketId && $job->afterCommit === true);
        Queue::assertPushed(AnalyzeTicketJob::class, 1);
    }

    public function test_customer_cannot_send_status_or_priority_on_store_or_update(): void
    {
        Queue::fake();
        $customer = $this->createUserWithRole(User::ROLE_CUSTOMER);
        $ticket = $this->createTicket($customer);

        Sanctum::actingAs($customer);

        $this->postJson('/api/tickets', [
            'title' => 'Blocked',
            'description' => 'Trying to set fields',
            'status' => 'open',
            'priority' => 'high',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['status', 'priority']);

        $this->postJson('/api/tickets', [
            'title' => 'Null blocked',
            'description' => 'Trying null values',
            'status' => null,
            'priority' => null,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['status', 'priority']);

        Queue::assertNothingPushed();

        $this->patchJson("/api/tickets/{$ticket->id}", [
            'status' => 'closed',
            'priority' => 'urgent',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['status', 'priority']);
    }

    public function test_customer_update_requeues_embedding_only_for_own_ticket_and_cannot_delete(): void
    {
        Queue::fake();
        $customer = $this->createUserWithRole(User::ROLE_CUSTOMER);
        $other = $this->createUserWithRole(User::ROLE_CUSTOMER);
        $ownTicket = $this->createTicket($customer, ['title' => 'Old title']);
        $otherTicket = $this->createTicket($other);

        Sanctum::actingAs($customer);

        $this->patchJson("/api/tickets/{$ownTicket->id}", [
            'title' => 'New title',
            'category' => 'account',
        ])->assertOk()
            ->assertJsonPath('data.title', 'New title')
            ->assertJsonPath('data.category', 'account')
            ->assertJsonMissingPath('data.suggested_reply');

        Queue::assertPushed(GenerateTicketEmbeddingJob::class, fn (GenerateTicketEmbeddingJob $job): bool => $job->ticket->id === $ownTicket->id && $job->afterCommit === true);

        $this->patchJson("/api/tickets/{$otherTicket->id}", ['title' => 'Nope'])->assertForbidden();
        $this->deleteJson("/api/tickets/{$ownTicket->id}")->assertForbidden();
    }

    public function test_agent_sees_all_tickets_with_suggested_reply_and_only_changes_status_and_priority(): void
    {
        Queue::fake();
        $customer1 = $this->createUserWithRole(User::ROLE_CUSTOMER);
        $customer2 = $this->createUserWithRole(User::ROLE_CUSTOMER);
        $agent = $this->createUserWithRole(User::ROLE_AGENT);

        $ticket1 = $this->createTicket($customer1, ['suggested_reply' => 'Check logs.']);
        $this->createTicket($customer2);

        Sanctum::actingAs($agent);

        $this->getJson('/api/tickets')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson("/api/tickets/{$ticket1->id}")
            ->assertOk()
            ->assertJsonPath('data.suggested_reply', 'Check logs.');

        $this->postJson('/api/tickets', [
            'title' => 'Agent ticket',
            'description' => 'Forbidden',
        ])->assertForbidden();

        $this->patchJson("/api/tickets/{$ticket1->id}", [
            'status' => 'in_progress',
            'priority' => 'high',
        ])->assertOk()
            ->assertJsonPath('data.status', 'in_progress')
            ->assertJsonPath('data.priority', 'high');

        Queue::assertNotPushed(GenerateTicketEmbeddingJob::class);

        $this->patchJson("/api/tickets/{$ticket1->id}", [
            'title' => 'Not allowed',
            'description' => 'Not allowed',
            'category' => 'other',
            'suggested_reply' => 'Not allowed',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'description', 'category', 'suggested_reply']);

        $this->deleteJson("/api/tickets/{$ticket1->id}")->assertForbidden();
    }

    public function test_admin_has_full_access_to_tickets(): void
    {
        Queue::fake();
        $customer = $this->createUserWithRole(User::ROLE_CUSTOMER);
        $admin = $this->createUserWithRole(User::ROLE_ADMIN);
        $customerTicket = $this->createTicket($customer);

        Sanctum::actingAs($admin);

        $this->getJson('/api/tickets')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $storeResponse = $this->postJson('/api/tickets', [
            'title' => 'Admin ticket',
            'description' => 'Created by admin',
            'status' => 'resolved',
            'priority' => 'urgent',
            'category' => 'technical',
            'suggested_reply' => 'Done.',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonPath('data.priority', 'urgent')
            ->assertJsonPath('data.suggested_reply', 'Done.');

        $adminTicketId = $storeResponse->json('data.id');

        $this->patchJson("/api/tickets/{$customerTicket->id}", [
            'title' => 'Admin edited',
            'status' => 'closed',
            'priority' => 'low',
            'suggested_reply' => 'Resolved by admin.',
        ])->assertOk()
            ->assertJsonPath('data.title', 'Admin edited')
            ->assertJsonPath('data.status', 'closed')
            ->assertJsonPath('data.priority', 'low')
            ->assertJsonPath('data.suggested_reply', 'Resolved by admin.');

        $this->deleteJson("/api/tickets/{$adminTicketId}")->assertNoContent();
        $this->assertDatabaseMissing('tickets', ['id' => $adminTicketId]);
    }

    public function test_unknown_role_cannot_access_tickets(): void
    {
        $unknown = $this->createUserWithRole('guest');
        Sanctum::actingAs($unknown);

        $this->getJson('/api/tickets')->assertForbidden();
    }

    public function test_similar_tickets_endpoint_is_restricted_and_returns_top_three_by_cosine_similarity(): void
    {
        $customer = $this->createUserWithRole(User::ROLE_CUSTOMER);
        $agent = $this->createUserWithRole(User::ROLE_AGENT);
        $admin = $this->createUserWithRole(User::ROLE_ADMIN);

        $source = $this->createTicket($customer, ['title' => 'Source'], [0.6, 0.8, 0.0]);
        $closest = $this->createTicket($customer, ['title' => 'Closest', 'suggested_reply' => 'Draft 1'], [0.6, 0.8, 0.0]);
        $second = $this->createTicket($customer, ['title' => 'Second'], [0.8, 0.6, 0.0]);
        $third = $this->createTicket($customer, ['title' => 'Third'], [0.0, 1.0, 0.0]); // sim = 0.8
        $this->createTicket($customer, ['title' => 'Below threshold'], [1.0, 0.0, 0.0]); // sim = 0.6 (< 0.70)
        $this->createTicket($customer, ['title' => 'Fourth'], [0.0, 0.0, 1.0]);
        $this->createTicket($customer, ['title' => 'Wrong dim'], [1.0, 0.0]);
        $noEmbedding = $this->createTicket($customer, ['title' => 'No embedding'], null);

        Sanctum::actingAs($customer);
        $this->getJson("/api/tickets/{$source->id}/similar")->assertForbidden();

        Sanctum::actingAs($agent);
        $response = $this->getJson("/api/tickets/{$source->id}/similar")
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', $closest->id)
            ->assertJsonPath('data.1.id', $second->id)
            ->assertJsonPath('data.2.id', $third->id)
            ->assertJsonPath('data.0.suggested_reply', 'Draft 1')
            ->assertJsonMissingPath('data.0.embedding')
            ->assertJsonMissingPath('data.0.embedding_model')
            ->assertJsonMissingPath('data.0.user');

        $scores = array_map('floatval', array_column($response->json('data'), 'similarity'));
        $this->assertSame([1.0, 0.96, 0.8], $scores);

        $this->getJson("/api/tickets/{$noEmbedding->id}/similar")
            ->assertOk()
            ->assertExactJson(['data' => []]);

        Sanctum::actingAs($admin);
        $this->getJson("/api/tickets/{$source->id}/similar")
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }
}
