<?php

namespace Tests\Feature;

use App\Jobs\AnalyzeTicketJob;
use App\Jobs\SendHighPriorityTicketNotificationJob;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AiTicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class TicketSentimentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.gemini.key', 'test-sentiment-gemini-key');
        Config::set('services.gemini.model', 'gemini-helium');
        Config::set('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1');
    }

    private function createUserWithRole(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    private function createTicket(User $owner, array $attributes = []): Ticket
    {
        return Ticket::forceCreate(array_merge([
            'user_id' => $owner->id,
            'title' => 'Billing issue on latest invoice',
            'description' => 'I was charged twice for my monthly subscription.',
            'status' => 'open',
            'priority' => 'medium',
        ], $attributes));
    }

    private function fakeAiResponse(array $payload): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => Http::response([
                'id' => 'int_sentiment',
                'status' => 'completed',
                'steps' => [[
                    'type' => 'model_output',
                    'content' => [[
                        'type' => 'text',
                        'text' => json_encode($payload, JSON_THROW_ON_ERROR),
                    ]],
                ]],
            ], 200),
        ]);
    }

    public static function allowedSentimentsProvider(): array
    {
        return [
            'positive' => ['positive'],
            'neutral' => ['neutral'],
            'negative' => ['negative'],
            'angry' => ['angry'],
        ];
    }

    #[DataProvider('allowedSentimentsProvider')]
    public function test_ai_service_sends_sentiment_schema_and_accepts_allowed_values(string $sentiment): void
    {
        $this->fakeAiResponse([
            'category' => 'billing',
            'priority' => 'low',
            'sentiment' => "  {$sentiment}  ",
            'suggested_reply' => 'Thanks for contacting us.',
        ]);

        $result = $this->app->make(AiTicketService::class)->analyze('Invoice question', 'Need copy of invoice.');

        $this->assertSame($sentiment, $result['sentiment']);

        Http::assertSent(function (HttpClientRequest $req): bool {
            $schema = $req['response_format']['schema'] ?? [];

            return ($schema['properties']['sentiment']['enum'] ?? null) === Ticket::SENTIMENTS
                && in_array('sentiment', $schema['required'] ?? [], true)
                && str_contains((string) $req['system_instruction'], 'positive, neutral, negative, or angry');
        });
    }

    public function test_analyze_job_rejects_invalid_sentiment_without_overwriting_ticket(): void
    {
        $customer = $this->createUserWithRole(User::ROLE_CUSTOMER, 'c-invalid@example.com');
        $ticket = $this->createTicket($customer, [
            'category' => 'existing',
            'priority' => 'low',
            'sentiment' => 'neutral',
        ]);

        $this->fakeAiResponse([
            'category' => 'billing',
            'priority' => 'high',
            'sentiment' => 'furious',
            'suggested_reply' => 'We apologize.',
        ]);

        try {
            (new AnalyzeTicketJob($ticket))->handle($this->app->make(AiTicketService::class));
            $this->fail('Expected RuntimeException for invalid sentiment.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('sentiment', $exception->getMessage());
        }

        $ticket->refresh();
        $this->assertSame('existing', $ticket->category);
        $this->assertSame('low', $ticket->priority);
        $this->assertSame('neutral', $ticket->sentiment);
        $this->assertNull($ticket->suggested_reply);
    }

    public static function angryEscalationProvider(): array
    {
        return [
            'low raises to medium without alert' => ['low', 'medium', false],
            'medium raises to high with alert' => ['medium', 'high', true],
            'high raises to urgent with alert' => ['high', 'urgent', true],
            'urgent stays urgent with alert' => ['urgent', 'urgent', true],
        ];
    }

    #[DataProvider('angryEscalationProvider')]
    public function test_angry_sentiment_raises_priority_by_one_level(
        string $aiPriority,
        string $expectedPriority,
        bool $shouldNotify
    ): void {
        Queue::fake();
        $customer = $this->createUserWithRole(User::ROLE_CUSTOMER, 'c-angry@example.com');
        $ticket = $this->createTicket($customer, ['priority' => 'low']);

        $this->fakeAiResponse([
            'category' => 'billing',
            'priority' => $aiPriority,
            'sentiment' => 'angry',
            'suggested_reply' => 'We are escalating this immediately.',
        ]);

        (new AnalyzeTicketJob($ticket))->handle($this->app->make(AiTicketService::class));

        $ticket->refresh();
        $this->assertSame('angry', $ticket->sentiment);
        $this->assertSame($expectedPriority, $ticket->priority);

        if ($shouldNotify) {
            Queue::assertPushed(SendHighPriorityTicketNotificationJob::class);
        } else {
            Queue::assertNotPushed(SendHighPriorityTicketNotificationJob::class);
        }
    }

    public function test_angry_sentiment_never_lowers_existing_higher_priority(): void
    {
        Queue::fake();
        $customer = $this->createUserWithRole(User::ROLE_CUSTOMER, 'c-nolower@example.com');

        $highTicket = $this->createTicket($customer, ['priority' => 'high']);
        $this->fakeAiResponse([
            'category' => 'billing',
            'priority' => 'low',
            'sentiment' => 'angry',
            'suggested_reply' => 'Escalating your case.',
        ]);

        (new AnalyzeTicketJob($highTicket))->handle($this->app->make(AiTicketService::class));

        $highTicket->refresh();
        $this->assertSame('angry', $highTicket->sentiment);
        $this->assertSame('high', $highTicket->priority);
        Queue::assertPushed(
            SendHighPriorityTicketNotificationJob::class,
            fn (SendHighPriorityTicketNotificationJob $job): bool => $job->ticket->id === $highTicket->id
        );
    }

    #[DataProvider('nonAngrySentimentsProvider')]
    public function test_non_angry_sentiment_does_not_raise_priority(string $sentiment): void
    {
        Queue::fake();
        $customer = $this->createUserWithRole(User::ROLE_CUSTOMER, 'c-nonangry@example.com');
        $ticket = $this->createTicket($customer, ['priority' => 'low']);

        $this->fakeAiResponse([
            'category' => 'general',
            'priority' => 'low',
            'sentiment' => $sentiment,
            'suggested_reply' => 'Happy to help.',
        ]);

        (new AnalyzeTicketJob($ticket))->handle($this->app->make(AiTicketService::class));

        $ticket->refresh();
        $this->assertSame($sentiment, $ticket->sentiment);
        $this->assertSame('low', $ticket->priority);
        Queue::assertNotPushed(SendHighPriorityTicketNotificationJob::class);
    }

    public static function nonAngrySentimentsProvider(): array
    {
        return [
            'positive' => ['positive'],
            'neutral' => ['neutral'],
            'negative' => ['negative'],
        ];
    }

    public function test_agent_set_priority_is_never_overridden_by_ai_even_when_angry(): void
    {
        Queue::fake();
        $customer = $this->createUserWithRole(User::ROLE_CUSTOMER, 'c-locked@example.com');
        $agent = $this->createUserWithRole(User::ROLE_AGENT, 'a-locked@example.com');
        $ticket = $this->createTicket($customer, ['priority' => 'medium']);

        Sanctum::actingAs($agent);
        $this->patchJson("/api/tickets/{$ticket->id}", ['priority' => 'low'])
            ->assertOk()
            ->assertJsonPath('data.priority', 'low')
            ->assertJsonMissingPath('data.priority_set_by_agent');

        $ticket->refresh();
        $this->assertTrue($ticket->priority_set_by_agent);

        $this->fakeAiResponse([
            'category' => 'billing',
            'priority' => 'urgent',
            'sentiment' => 'angry',
            'suggested_reply' => 'Draft reply saved anyway.',
        ]);

        (new AnalyzeTicketJob($ticket))->handle($this->app->make(AiTicketService::class));

        $ticket->refresh();
        $this->assertSame('low', $ticket->priority);
        $this->assertSame('angry', $ticket->sentiment);
        $this->assertSame('billing', $ticket->category);
        $this->assertSame('Draft reply saved anyway.', $ticket->suggested_reply);
        Queue::assertNotPushed(SendHighPriorityTicketNotificationJob::class);
    }

    public function test_agent_updating_status_only_does_not_lock_priority(): void
    {
        Queue::fake();
        $customer = $this->createUserWithRole(User::ROLE_CUSTOMER, 'c-statusonly@example.com');
        $agent = $this->createUserWithRole(User::ROLE_AGENT, 'a-statusonly@example.com');
        $ticket = $this->createTicket($customer, ['priority' => 'medium']);

        Sanctum::actingAs($agent);
        $this->patchJson("/api/tickets/{$ticket->id}", ['status' => 'in_progress'])->assertOk();

        $ticket->refresh();
        $this->assertFalse($ticket->priority_set_by_agent);

        $this->fakeAiResponse([
            'category' => 'billing',
            'priority' => 'medium',
            'sentiment' => 'angry',
            'suggested_reply' => 'Looking into it.',
        ]);

        (new AnalyzeTicketJob($ticket))->handle($this->app->make(AiTicketService::class));

        $ticket->refresh();
        $this->assertSame('high', $ticket->priority);
        $this->assertSame('angry', $ticket->sentiment);
        Queue::assertPushed(SendHighPriorityTicketNotificationJob::class);
    }

    public function test_admin_setting_priority_on_store_locks_it_against_ai_override(): void
    {
        Queue::fake();
        $admin = $this->createUserWithRole(User::ROLE_ADMIN, 'admin-store@example.com');

        Sanctum::actingAs($admin);
        $response = $this->postJson('/api/tickets', [
            'title' => 'Manual low priority ticket',
            'description' => 'Created by admin with an explicit priority.',
            'priority' => 'low',
        ])->assertCreated()
            ->assertJsonMissingPath('data.priority_set_by_agent');

        $ticket = Ticket::findOrFail($response->json('data.id'));
        $this->assertTrue($ticket->priority_set_by_agent);

        $this->fakeAiResponse([
            'category' => 'account',
            'priority' => 'high',
            'sentiment' => 'angry',
            'suggested_reply' => 'Draft reply.',
        ]);

        (new AnalyzeTicketJob($ticket))->handle($this->app->make(AiTicketService::class));

        $ticket->refresh();
        $this->assertSame('low', $ticket->priority);
        $this->assertSame('angry', $ticket->sentiment);
        Queue::assertNotPushed(SendHighPriorityTicketNotificationJob::class);
    }

    public function test_sentiment_is_visible_only_to_agents_and_admins(): void
    {
        Queue::fake();
        $customer = $this->createUserWithRole(User::ROLE_CUSTOMER, 'c-vis@example.com');
        $agent = $this->createUserWithRole(User::ROLE_AGENT, 'a-vis@example.com');
        $admin = $this->createUserWithRole(User::ROLE_ADMIN, 'ad-vis@example.com');

        $ticket = $this->createTicket($customer, [
            'sentiment' => 'angry',
            'suggested_reply' => 'Internal draft',
        ]);

        Sanctum::actingAs($customer);
        $this->getJson('/api/tickets')
            ->assertOk()
            ->assertJsonMissingPath('data.0.sentiment')
            ->assertJsonMissingPath('data.0.suggested_reply')
            ->assertJsonMissingPath('data.0.priority_set_by_agent');

        $this->getJson("/api/tickets/{$ticket->id}")
            ->assertOk()
            ->assertJsonMissingPath('data.sentiment')
            ->assertJsonMissingPath('data.suggested_reply')
            ->assertJsonMissingPath('data.priority_set_by_agent');

        $this->patchJson("/api/tickets/{$ticket->id}", ['title' => 'Updated billing title'])
            ->assertOk()
            ->assertJsonMissingPath('data.sentiment')
            ->assertJsonMissingPath('data.priority_set_by_agent');

        $this->postJson('/api/tickets', [
            'title' => 'Another issue',
            'description' => 'Testing response fields on create.',
        ])->assertCreated()
            ->assertJsonMissingPath('data.sentiment')
            ->assertJsonMissingPath('data.priority_set_by_agent');

        Sanctum::actingAs($agent);
        $this->getJson('/api/tickets')
            ->assertOk()
            ->assertJsonPath('data.1.sentiment', 'angry') // newest first: the ticket created above is data.0
            ->assertJsonMissingPath('data.0.priority_set_by_agent');

        $this->getJson("/api/tickets/{$ticket->id}")
            ->assertOk()
            ->assertJsonPath('data.sentiment', 'angry')
            ->assertJsonMissingPath('data.priority_set_by_agent');

        Sanctum::actingAs($admin);
        $this->getJson("/api/tickets/{$ticket->id}")
            ->assertOk()
            ->assertJsonPath('data.sentiment', 'angry')
            ->assertJsonMissingPath('data.priority_set_by_agent');
    }

    public function test_sentiment_and_priority_set_by_agent_cannot_be_mass_assigned_or_sent_via_api(): void
    {
        $ticket = new Ticket;
        $ticket->fill([
            'title' => 'Safe',
            'description' => 'Safe description',
            'sentiment' => 'angry',
            'priority_set_by_agent' => true,
        ]);
        $this->assertNull($ticket->sentiment);
        $this->assertNull($ticket->priority_set_by_agent);

        $customer = $this->createUserWithRole(User::ROLE_CUSTOMER, 'c-mass@example.com');
        $admin = $this->createUserWithRole(User::ROLE_ADMIN, 'ad-mass@example.com');
        $existing = $this->createTicket($customer);

        Sanctum::actingAs($customer);
        $this->postJson('/api/tickets', [
            'title' => 'Test title',
            'description' => 'Test description',
            'sentiment' => 'angry',
            'priority_set_by_agent' => true,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['sentiment', 'priority_set_by_agent']);

        Sanctum::actingAs($admin);
        $this->patchJson("/api/tickets/{$existing->id}", [
            'sentiment' => 'positive',
            'priority_set_by_agent' => true,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['sentiment', 'priority_set_by_agent']);
    }

    public function test_ticket_detail_page_renders_hidden_sentiment_badge_slot_in_en_and_ar(): void
    {
        $this->get('/tickets/1?lang=en')
            ->assertOk()
            ->assertSee('id="detail-sentiment-badge"', false)
            ->assertSee('aria-label="Sentiment"', false);

        $this->get('/tickets/1?lang=ar')
            ->assertOk()
            ->assertSee('id="detail-sentiment-badge"', false)
            ->assertSee('aria-label="الشعور"', false);
    }
}
