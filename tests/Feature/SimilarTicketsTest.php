<?php

namespace Tests\Feature;

use App\Jobs\GenerateTicketEmbeddingJob;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AiTicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SimilarTicketsTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    private function createTicket(
        User $owner,
        string $title,
        string $description = 'Ticket description',
        ?array $embedding = null,
        ?string $embeddingModel = null,
    ): Ticket {
        $ticket = Ticket::forceCreate([
            'user_id' => $owner->id,
            'title' => $title,
            'description' => $description,
            'status' => 'open',
            'priority' => 'medium',
        ]);

        if ($embedding !== null || $embeddingModel !== null) {
            $ticket->forceFill([
                'embedding' => $embedding,
                'embedding_model' => $embeddingModel,
            ])->save();
        }

        return $ticket;
    }

    public function test_config_defaults_use_gemini_embedding_2_and_similarity_threshold(): void
    {
        $this->assertSame('gemini-embedding-2', config('services.gemini.embedding_model'));
        $this->assertSame(0.70, config('services.gemini.similarity_threshold'));
    }

    public function test_embedding_job_uses_gemini_embedding_2_format_and_stores_model(): void
    {
        Config::set('services.gemini.key', 'test-embed-key');
        Config::set('services.gemini.embedding_model', 'gemini-embedding-2');
        Config::set('services.gemini.embedding_dimensions', 3);
        Config::set('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1');

        $customer = $this->createUserWithRole(User::ROLE_CUSTOMER);
        $ticket = $this->createTicket($customer, 'Payment gateway timeout', 'Checkout fails with HTTP 502.');

        Http::fake([
            'https://generativelanguage.googleapis.com/v1/models/gemini-embedding-2:embedContent' => Http::response([
                'embedding' => ['values' => [3.0, 4.0, 0.0]],
            ], 200),
        ]);

        (new GenerateTicketEmbeddingJob($ticket))->handle($this->app->make(AiTicketService::class));

        $ticket->refresh();
        $this->assertSame([0.6, 0.8, 0.0], array_map('floatval', $ticket->embedding ?? []));
        $this->assertSame('gemini-embedding-2', $ticket->embedding_model);
        $this->assertArrayNotHasKey('embedding', $ticket->toArray());
        $this->assertArrayNotHasKey('embedding_model', $ticket->toArray());

        Http::assertSent(function (HttpClientRequest $req): bool {
            $text = (string) ($req['content']['parts'][0]['text'] ?? '');

            return $req->url() === 'https://generativelanguage.googleapis.com/v1/models/gemini-embedding-2:embedContent'
                && $req->hasHeader('x-goog-api-key', 'test-embed-key')
                && $req['model'] === 'models/gemini-embedding-2'
                && ! isset($req['embedContentConfig']['taskType'])
                && ($req['embedContentConfig']['outputDimensionality'] ?? null) === 3
                && str_starts_with($text, 'title: Payment gateway timeout | text: Checkout fails with HTTP 502.');
        });
    }

    public function test_embedding_recomputes_only_when_title_or_description_changes(): void
    {
        Queue::fake();
        $customer = $this->createUserWithRole(User::ROLE_CUSTOMER);
        $agent = $this->createUserWithRole(User::ROLE_AGENT);

        Sanctum::actingAs($customer);
        $created = $this->postJson('/api/tickets', [
            'title' => 'Initial title',
            'description' => 'Initial description',
            'category' => 'billing',
        ])->assertCreated();
        $ticketId = $created->json('data.id');
        Queue::assertPushed(GenerateTicketEmbeddingJob::class, 1);

        // Category-only update does NOT recompute.
        $this->patchJson("/api/tickets/{$ticketId}", ['category' => 'payments'])->assertOk();
        Queue::assertPushed(GenerateTicketEmbeddingJob::class, 1);

        // Title-only update DOES recompute.
        $this->patchJson("/api/tickets/{$ticketId}", ['title' => 'Updated title'])->assertOk();
        Queue::assertPushed(GenerateTicketEmbeddingJob::class, 2);

        // Description-only update DOES recompute.
        $this->patchJson("/api/tickets/{$ticketId}", ['description' => 'Updated description'])->assertOk();
        Queue::assertPushed(GenerateTicketEmbeddingJob::class, 3);

        // Agent status/priority update does NOT recompute.
        Sanctum::actingAs($agent);
        $this->patchJson("/api/tickets/{$ticketId}", ['status' => 'in_progress', 'priority' => 'high'])->assertOk();
        Queue::assertPushed(GenerateTicketEmbeddingJob::class, 3);
    }

    public function test_similar_endpoint_enforces_threshold_model_match_and_roles(): void
    {
        Config::set('services.gemini.similarity_threshold', 0.70);

        $customer = $this->createUserWithRole(User::ROLE_CUSTOMER);
        $agent = $this->createUserWithRole(User::ROLE_AGENT);
        $admin = $this->createUserWithRole(User::ROLE_ADMIN);

        $source = $this->createTicket($customer, 'Source', 'desc', [1.0, 0.0, 0.0], 'gemini-embedding-2');
        $match1 = $this->createTicket($customer, 'Match 1', 'desc', [1.0, 0.0, 0.0], 'gemini-embedding-2');          // 1.00
        $match2 = $this->createTicket($customer, 'Match 2', 'desc', [0.95, 0.31225, 0.0], 'gemini-embedding-2');      // ~0.95
        $match3 = $this->createTicket($customer, 'Match 3', 'desc', [0.85, 0.52678, 0.0], 'gemini-embedding-2');      // ~0.85
        $this->createTicket($customer, 'Match 4', 'desc', [0.75, 0.66144, 0.0], 'gemini-embedding-2');                // ~0.75 (cut by top 3)
        $this->createTicket($customer, 'Below threshold', 'desc', [0.69, 0.72381, 0.0], 'gemini-embedding-2');        // ~0.69 (< 0.70)
        $this->createTicket($customer, 'Old model', 'desc', [1.0, 0.0, 0.0], 'gemini-embedding-001');                 // skipped (different model)
        $this->createTicket($customer, 'Wrong dim', 'desc', [1.0, 0.0], 'gemini-embedding-2');                        // skipped (wrong dims)
        $this->createTicket($customer, 'No vector', 'desc', null, null);                                              // skipped

        // Unauthenticated & customer denied.
        $this->getJson("/api/tickets/{$source->id}/similar")->assertUnauthorized();
        Sanctum::actingAs($customer);
        $this->getJson("/api/tickets/{$source->id}/similar")->assertForbidden();

        // Agent receives strictly top 3 matching-model tickets above threshold.
        Sanctum::actingAs($agent);
        $this->getJson("/api/tickets/{$source->id}/similar")
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', $match1->id)
            ->assertJsonPath('data.1.id', $match2->id)
            ->assertJsonPath('data.2.id', $match3->id)
            ->assertJsonMissingPath('data.0.embedding')
            ->assertJsonMissingPath('data.0.embedding_model');

        // Raising threshold restricts results further.
        Config::set('services.gemini.similarity_threshold', 0.90);
        Sanctum::actingAs($admin);
        $this->getJson("/api/tickets/{$source->id}/similar")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $match1->id)
            ->assertJsonPath('data.1.id', $match2->id);

        // Extremely high threshold returns empty list.
        Config::set('services.gemini.similarity_threshold', 1.0);
        $match1->forceFill(['embedding' => [0.99, 0.14107, 0.0]])->save();
        $this->getJson("/api/tickets/{$source->id}/similar")
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }

    public function test_backfill_command_queues_missing_and_outdated_tickets_and_supports_force(): void
    {
        Queue::fake();
        Config::set('services.gemini.embedding_model', 'gemini-embedding-2');

        $customer = $this->createUserWithRole(User::ROLE_CUSTOMER);
        $missing = $this->createTicket($customer, 'Missing vector');
        $outdated = $this->createTicket($customer, 'Old model', 'desc', [1.0, 0.0, 0.0], 'gemini-embedding-001');
        $current = $this->createTicket($customer, 'Current model', 'desc', [1.0, 0.0, 0.0], 'gemini-embedding-2');

        $this->artisan('tickets:backfill-embeddings', ['--chunk' => 1])
            ->assertSuccessful();

        Queue::assertPushed(GenerateTicketEmbeddingJob::class, 2);
        Queue::assertPushed(GenerateTicketEmbeddingJob::class, fn (GenerateTicketEmbeddingJob $j): bool => $j->ticket->id === $missing->id);
        Queue::assertPushed(GenerateTicketEmbeddingJob::class, fn (GenerateTicketEmbeddingJob $j): bool => $j->ticket->id === $outdated->id);
        Queue::assertNotPushed(GenerateTicketEmbeddingJob::class, fn (GenerateTicketEmbeddingJob $j): bool => $j->ticket->id === $current->id);

        Queue::fake();
        $this->artisan('tickets:backfill-embeddings', ['--force' => true])
            ->assertSuccessful();

        Queue::assertPushed(GenerateTicketEmbeddingJob::class, 3);
    }

    public function test_backfill_command_sync_mode_uses_http_fake_and_continues_on_errors(): void
    {
        Config::set('services.gemini.key', 'test-embed-key');
        Config::set('services.gemini.embedding_model', 'gemini-embedding-2');
        Config::set('services.gemini.embedding_dimensions', 3);
        Config::set('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1');

        $customer = $this->createUserWithRole(User::ROLE_CUSTOMER);
        $t1 = $this->createTicket($customer, 'First ticket');
        $t2 = $this->createTicket($customer, 'Second ticket');

        $this->artisan('tickets:backfill-embeddings', ['--chunk' => 0])
            ->assertExitCode(2);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1/models/gemini-embedding-2:embedContent' => Http::sequence()
                ->push(['error' => 'temporary error'], 500)
                ->push(['embedding' => ['values' => [0.0, 3.0, 4.0]]], 200),
        ]);

        $this->artisan('tickets:backfill-embeddings', ['--sync' => true, '--chunk' => 1])
            ->assertFailed();

        $t1->refresh();
        $t2->refresh();

        $this->assertNull($t1->embedding);
        $this->assertSame([0.0, 0.6, 0.8], array_map('floatval', $t2->embedding ?? []));
        $this->assertSame('gemini-embedding-2', $t2->embedding_model);
    }

    public function test_ticket_detail_page_renders_similar_tickets_panel_in_en_and_ar(): void
    {
        $this->get('/tickets/1?lang=en')
            ->assertOk()
            ->assertSee('similar-tickets-section', false)
            ->assertSee('Similar tickets')
            ->assertSee('No similar tickets above the similarity threshold yet.');

        $this->get('/tickets/1?lang=ar')
            ->assertOk()
            ->assertSee('similar-tickets-section', false)
            ->assertSee('تذاكر مشابهة')
            ->assertSee('لا توجد تذاكر مشابهة تتجاوز عتبة التشابه حتى الآن.');
    }
}
