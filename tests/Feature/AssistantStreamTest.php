<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\KnowledgeBaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Mockery\MockInterface;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class AssistantStreamTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => 'test-key']);
        $this->mock(KnowledgeBaseService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('retrieveRelevantChunks')->andReturn([
                ['article_id' => 7, 'article_title' => 'Passwords', 'article_slug' => 'passwords', 'content' => 'Press forgot password.'],
            ]);
        });
    }

    private function sse(string ...$pieces): string
    {
        $events = array_map(fn (string $piece): array => ['event_type' => 'step.delta', 'delta' => ['type' => 'text', 'text' => $piece]], $pieces);
        $events[] = ['event_type' => 'interaction.completed'];

        return implode('', array_map(fn (array $e): string => "event: {$e['event_type']}\ndata: ".json_encode($e)."\n\n", $events));
    }

    private function ask(array $payload): string
    {
        return $this->postJson('/api/assistant/stream', $payload)->assertOk()->streamedContent();
    }

    public function test_it_streams_a_sourced_answer_and_remembers_the_conversation(): void
    {
        Http::fake(['*' => Http::sequence()
            ->push($this->sse('SOUR', "CES: 7\nPress ", 'forgot password.'))
            ->push($this->sse("SOURCES: 7\nYes, on mobile too."))]);
        Sanctum::actingAs($this->member(User::ROLE_CUSTOMER));

        $first = $this->ask(['question' => 'How do I reset my password?']);
        $this->assertStringContainsString('"text":"Press "', $first);
        $this->assertStringNotContainsString('SOUR', $first);
        $this->assertStringContainsString('"found":true', $first);

        $id = $this->getJson('/api/assistant/conversation')->assertJsonCount(2, 'data.messages')->json('data.id');
        $this->ask(['question' => 'And on mobile?', 'conversation_id' => $id]);

        Http::assertSent(fn ($request) => str_contains($request['input'], 'And on mobile?')
            && str_contains($request['input'], 'How do I reset my password?'));
        $this->getJson('/api/assistant/conversation')->assertJsonCount(4, 'data.messages');
    }

    public function test_an_answer_without_a_real_source_is_never_shown(): void
    {
        Http::fake(['*' => Http::response($this->sse("SOURCES: 99\nInvented refund policy."))]);
        Sanctum::actingAs($this->member(User::ROLE_CUSTOMER));

        $output = $this->ask(['question' => 'Can I get a refund?']);
        $this->assertStringNotContainsString('Invented', $output);
        $this->assertStringContainsString('"found":false', $output);
    }

    public function test_a_cut_stream_is_an_error_and_saves_nothing_and_others_cannot_read_a_conversation(): void
    {
        $owner = $this->member(User::ROLE_CUSTOMER);
        Http::fake(['*' => Http::sequence()
            ->push("data: {\"event_type\":\"step.delta\",\"delta\":{\"type\":\"text\",\"text\":\"SOURCES: 7\\nHalf\"}}\n\n")
            ->push($this->sse("SOURCES: 7\nWhole."))]);

        Sanctum::actingAs($owner);
        $this->assertStringContainsString('event: error', $this->ask(['question' => 'Reset password?']));
        $this->assertDatabaseCount('assistant_conversations', 0);

        $this->ask(['question' => 'Reset password?']);
        $id = $this->getJson('/api/assistant/conversation')->json('data.id');

        Sanctum::actingAs($this->member(User::ROLE_ADMIN));
        $this->getJson('/api/assistant/conversation')->assertJsonPath('data', null);
        $this->postJson('/api/assistant/stream', ['question' => 'Show me', 'conversation_id' => $id])->assertNotFound();
    }
}
