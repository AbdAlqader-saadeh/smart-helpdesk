<?php

namespace Tests\Feature;

use App\Jobs\AnalyzeTicketJob;
use App\Jobs\GenerateTicketEmbeddingJob;
use App\Jobs\SendHighPriorityTicketNotificationJob;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\Channels\TelegramChannel;
use App\Notifications\HighPriorityTicketNotification;
use App\Services\AiTicketService;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class TicketAiAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    private string $geminiKey = 'test-secret-gemini-key';

    private string $telegramToken = '123456:TOP_SECRET_TELEGRAM_TOKEN';

    private string $telegramChatId = '-10099887766';

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('mail.default', 'array');
        Config::set('services.gemini.key', $this->geminiKey);
        Config::set('services.gemini.model', 'gemini-helium');
        Config::set('services.gemini.embedding_model', 'gemini-embedding-001');
        Config::set('services.gemini.embedding_dimensions', 3);
        Config::set('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1');

        Config::set('services.telegram.bot_token', $this->telegramToken);
        Config::set('services.telegram.chat_id', $this->telegramChatId);
        Config::set('services.telegram.base_url', 'https://api.telegram.org');
    }

    private function createUserWithRole(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    private function createTicket(array $attributes = []): Ticket
    {
        $customer = $this->createUserWithRole(User::ROLE_CUSTOMER, 'customer@example.com');

        return Ticket::forceCreate(array_merge([
            'user_id' => $customer->id,
            'title' => 'Checkout <down> *critical*',
            'description' => 'Payments failing with 502 error for all users.',
        ], $attributes));
    }

    public static function priorityDispatchProvider(): array
    {
        return [
            'low skips notification' => ['low', false],
            'medium skips notification' => ['medium', false],
            'high dispatches notification' => ['high', true],
            'urgent dispatches notification' => ['urgent', true],
        ];
    }

    #[DataProvider('priorityDispatchProvider')]
    public function test_analyze_job_calls_gemini_saves_fields_and_dispatches_notifications_by_priority(
        string $priority,
        bool $shouldNotify
    ): void {
        Queue::fake();
        $ticket = $this->createTicket();

        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => Http::response([
                'id' => 'int_1',
                'status' => 'completed',
                'steps' => [
                    ['type' => 'thought', 'summary' => 'Classify ticket'],
                    [
                        'type' => 'model_output',
                        'content' => [[
                            'type' => 'text',
                            'text' => json_encode([
                                'category' => '  payments  ',
                                'priority' => $priority,
                                'sentiment' => 'neutral',
                                'suggested_reply' => 'We are checking the 502 payment errors.',
                            ], JSON_THROW_ON_ERROR),
                        ]],
                    ],
                ],
            ], 200),
        ]);

        (new AnalyzeTicketJob($ticket))->handle($this->app->make(AiTicketService::class));

        $ticket->refresh();
        $this->assertSame('payments', $ticket->category);
        $this->assertSame($priority, $ticket->priority);
        $this->assertSame('We are checking the 502 payment errors.', $ticket->suggested_reply);

        Http::assertSent(function (HttpClientRequest $req): bool {
            return $req->url() === 'https://generativelanguage.googleapis.com/v1/interactions'
                && ! str_contains($req->url(), $this->geminiKey)
                && $req->hasHeader('x-goog-api-key', $this->geminiKey)
                && $req['model'] === 'gemini-helium'
                && $req['store'] === false
                && ($req['response_format']['type'] ?? null) === 'text'
                && ($req['response_format']['mime_type'] ?? null) === 'application/json'
                && ($req['response_format']['schema']['properties']['priority']['enum'] ?? null) === Ticket::PRIORITIES
                && ($req['response_format']['schema']['properties']['sentiment']['enum'] ?? null) === Ticket::SENTIMENTS;
        });

        if ($shouldNotify) {
            Queue::assertPushed(
                SendHighPriorityTicketNotificationJob::class,
                fn (SendHighPriorityTicketNotificationJob $job): bool => $job->ticket->id === $ticket->id && $job->afterCommit === true
            );
        } else {
            Queue::assertNotPushed(SendHighPriorityTicketNotificationJob::class);
        }
    }

    public function test_analyze_job_rejects_invalid_priority_without_overwriting_ticket(): void
    {
        $ticket = $this->createTicket(['category' => 'existing', 'priority' => 'low']);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => Http::response([
                'steps' => [[
                    'type' => 'model_output',
                    'content' => [[
                        'type' => 'text',
                        'text' => json_encode([
                            'category' => 'billing',
                            'priority' => 'critical',
                            'sentiment' => 'negative',
                            'suggested_reply' => 'Draft reply',
                        ], JSON_THROW_ON_ERROR),
                    ]],
                ]],
            ], 200),
        ]);

        try {
            (new AnalyzeTicketJob($ticket))->handle($this->app->make(AiTicketService::class));
            $this->fail('Expected RuntimeException for invalid priority.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('priority', $exception->getMessage());
        }

        $ticket->refresh();
        $this->assertSame('existing', $ticket->category);
        $this->assertSame('low', $ticket->priority);
        $this->assertNull($ticket->suggested_reply);
    }

    public function test_analyze_job_handles_http_error_and_logs_failure_without_leaking_key(): void
    {
        $ticket = $this->createTicket();

        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => Http::response(['error' => 'server error'], 500),
        ]);

        try {
            (new AnalyzeTicketJob($ticket))->handle($this->app->make(AiTicketService::class));
            $this->fail('Expected RuntimeException for HTTP 500.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('500', $exception->getMessage());
            $this->assertStringNotContainsString($this->geminiKey, $exception->getMessage());
        }

        Log::shouldReceive('error')
            ->once()
            ->withArgs(fn (string $msg, array $ctx): bool => ($ctx['ticket_id'] ?? null) === $ticket->id && ($ctx['exception'] ?? null) === 'ai failed');

        (new AnalyzeTicketJob($ticket))->failed(new RuntimeException('ai failed'));
    }

    public function test_embedding_job_calls_gemini_and_stores_normalized_vector(): void
    {
        $ticket = $this->createTicket();

        Http::fake([
            'https://generativelanguage.googleapis.com/v1/models/gemini-embedding-001:embedContent' => Http::response([
                'embedding' => ['values' => [3.0, 4.0, 0.0]],
            ], 200),
        ]);

        (new GenerateTicketEmbeddingJob($ticket))->handle($this->app->make(AiTicketService::class));

        $ticket->refresh();
        $this->assertSame([0.6, 0.8, 0.0], array_map('floatval', $ticket->embedding ?? []));

        Http::assertSent(function (HttpClientRequest $req): bool {
            return $req->url() === 'https://generativelanguage.googleapis.com/v1/models/gemini-embedding-001:embedContent'
                && $req->hasHeader('x-goog-api-key', $this->geminiKey)
                && $req['model'] === 'models/gemini-embedding-001'
                && ($req['embedContentConfig']['taskType'] ?? null) === 'SEMANTIC_SIMILARITY'
                && ($req['embedContentConfig']['outputDimensionality'] ?? null) === 3;
        });
    }

    public function test_embedding_service_omits_task_type_for_gemini_embedding_2(): void
    {
        Config::set('services.gemini.embedding_model', 'gemini-embedding-2');

        Http::fake([
            'https://generativelanguage.googleapis.com/v1/models/gemini-embedding-2:embedContent' => Http::response([
                'embedding' => ['values' => [1.0, 0.0, 0.0]],
            ], 200),
        ]);

        $vector = $this->app->make(AiTicketService::class)->embed('Title', 'Description');
        $this->assertSame([1.0, 0.0, 0.0], $vector);

        Http::assertSent(fn (HttpClientRequest $req): bool => ! isset($req['embedContentConfig']['taskType']));
    }

    public function test_embedding_service_rejects_wrong_dimensions_and_http_error(): void
    {
        Http::fake([
            'https://generativelanguage.googleapis.com/v1/models/gemini-embedding-001:embedContent' => Http::sequence()
                ->push(['embedding' => ['values' => [1.0, 2.0]]], 200)
                ->push(['error' => 'boom'], 500),
        ]);

        $service = $this->app->make(AiTicketService::class);

        try {
            $service->embed('T', 'D');
            $this->fail('Expected RuntimeException for dimension mismatch.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('expected 3', $exception->getMessage());
        }

        try {
            $service->embed('T', 'D');
            $this->fail('Expected RuntimeException for HTTP 500.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('500', $exception->getMessage());
            $this->assertStringNotContainsString($this->geminiKey, $exception->getMessage());
        }
    }

    public function test_high_priority_notification_sends_email_to_agents_and_admins_and_telegram_alert(): void
    {
        $ticket = $this->createTicket(['priority' => 'urgent', 'category' => 'payments']);
        $this->createUserWithRole(User::ROLE_AGENT, 'agent@example.com');
        $this->createUserWithRole(User::ROLE_ADMIN, 'admin@example.com');

        Http::fake([
            "https://api.telegram.org/bot{$this->telegramToken}/sendMessage" => Http::response(['ok' => true], 200),
        ]);

        $mailer = Mail::mailer('array');
        $mailer->getSymfonyTransport()->flush();

        (new SendHighPriorityTicketNotificationJob($ticket))->handle();

        $sentMessages = $mailer->getSymfonyTransport()->messages();
        $recipients = [];
        foreach ($sentMessages as $sent) {
            foreach ($sent->getOriginalMessage()->getTo() as $address) {
                $recipients[] = $address->getAddress();
            }
        }
        sort($recipients);

        $this->assertSame(['admin@example.com', 'agent@example.com'], $recipients);
        $this->assertStringContainsString('[URGENT]', $sentMessages[0]->getOriginalMessage()->getSubject());

        Http::assertSent(function (HttpClientRequest $req) use ($ticket): bool {
            $text = (string) $req['text'];

            return $req->url() === "https://api.telegram.org/bot{$this->telegramToken}/sendMessage"
                && (string) $req['chat_id'] === $this->telegramChatId
                && ! isset($req['parse_mode'])
                && str_contains($text, '[URGENT]')
                && str_contains($text, "Ticket #{$ticket->id}")
                && str_contains($text, 'payments')
                && ! str_contains($text, $ticket->title)
                && ! str_contains($text, $ticket->description)
                && ! str_contains($text, 'customer@example.com');
        });
    }

    public function test_notification_job_skips_downgraded_low_priority_ticket(): void
    {
        Notification::fake();
        $ticket = $this->createTicket(['priority' => 'low']);

        (new SendHighPriorityTicketNotificationJob($ticket))->handle();

        Notification::assertNothingSent();
    }

    public function test_telegram_failure_still_delivers_email_and_does_not_leak_bot_token(): void
    {
        $ticket = $this->createTicket(['priority' => 'high']);
        $this->createUserWithRole(User::ROLE_AGENT, 'agent@example.com');
        $this->createUserWithRole(User::ROLE_ADMIN, 'admin@example.com');

        Http::fake([
            "https://api.telegram.org/bot{$this->telegramToken}/sendMessage" => Http::response(['ok' => false], 500),
        ]);

        $mailer = Mail::mailer('array');
        $mailer->getSymfonyTransport()->flush();

        try {
            (new SendHighPriorityTicketNotificationJob($ticket))->handle();
            $this->fail('Expected RuntimeException when Telegram fails.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Telegram', $exception->getMessage());
            $this->assertStringNotContainsString($this->telegramToken, $exception->getMessage());
        }

        $this->assertCount(2, $mailer->getSymfonyTransport()->messages());
    }

    public function test_retried_alert_job_does_not_email_twice(): void
    {
        $ticket = $this->createTicket(['priority' => 'high']);
        $this->createUserWithRole(User::ROLE_AGENT, 'agent@example.com');

        Http::fake(['*' => Http::response(['ok' => false], 500)]);

        $mailer = Mail::mailer('array');
        $mailer->getSymfonyTransport()->flush();

        $queueJob = \Mockery::mock(Job::class);
        $queueJob->shouldReceive('uuid')->andReturn('same-job');
        $job = new SendHighPriorityTicketNotificationJob($ticket);
        $job->setJob($queueJob);

        foreach ([1, 2] as $attempt) {
            try {
                $job->handle();
                $this->fail('Expected RuntimeException when Telegram fails.');
            } catch (RuntimeException) {
                // Telegram still failing; the job would be retried.
            }
        }

        $this->assertCount(1, $mailer->getSymfonyTransport()->messages());
        Http::assertSentCount(2);
    }

    public function test_telegram_connection_exception_does_not_leak_bot_token(): void
    {
        $ticket = $this->createTicket(['priority' => 'high']);

        Http::fake(fn () => throw new ConnectionException("cURL error for https://api.telegram.org/bot{$this->telegramToken}/sendMessage"));

        try {
            (new TelegramChannel)->send(
                Notification::route('telegram', $this->telegramChatId),
                new HighPriorityTicketNotification($ticket),
            );
            $this->fail('Expected RuntimeException on ConnectionException.');
        } catch (RuntimeException $exception) {
            $this->assertStringNotContainsString($this->telegramToken, $exception->getMessage());
        }
    }

    public function test_missing_telegram_config_logs_warning_and_still_sends_email(): void
    {
        Config::set('services.telegram.bot_token', '');
        Config::set('services.telegram.chat_id', '');

        $ticket = $this->createTicket(['priority' => 'high']);
        $this->createUserWithRole(User::ROLE_AGENT, 'agent@example.com');

        $mailer = Mail::mailer('array');
        $mailer->getSymfonyTransport()->flush();

        Log::shouldReceive('warning')->once();

        (new SendHighPriorityTicketNotificationJob($ticket))->handle();

        $this->assertCount(1, $mailer->getSymfonyTransport()->messages());
    }
}
