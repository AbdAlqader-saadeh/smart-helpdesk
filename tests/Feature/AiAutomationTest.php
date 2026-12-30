<?php

namespace Tests\Feature;

use App\Jobs\AutoReplyJob;
use App\Jobs\ScoreConversationJob;
use App\Jobs\SendChannelReplyJob;
use App\Models\Channel;
use App\Models\CustomRole;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeArticleChunk;
use App\Models\Organization;
use App\Models\Ticket;
use App\Models\TicketQualityScore;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class AiAutomationTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    private const ANSWER = 'Open Settings and press Reset password.';

    /** @var array<string, mixed> what the faked AI says */
    private array $ai = [];

    private KnowledgeArticle $article;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.gemini.key', 'test-key');
        Config::set('services.gemini.embedding_dimensions', 3);
        Config::set('services.telegram.bot_token', '');

        $this->ai = [
            'sentiment' => 'neutral', 'priority' => 'medium', 'found' => true, 'answer' => self::ANSWER,
            'grounded' => true, 'score' => ['clarity' => 4, 'tone' => 5, 'resolution' => 3, 'note' => 'Clear.'],
        ];
        $this->article = $this->article(Organization::default(), 'Reset your password');

        Http::fake(function (Request $request) {
            if (str_contains($request->url(), ':embedContent')) {
                return Http::response(['embedding' => ['values' => [1, 0, 0]]]);
            }
            $system = (string) ($request['system_instruction'] ?? '');
            $output = match (true) {
                str_contains($system, 'triage') => ['category' => 'account', 'priority' => $this->ai['priority'], 'sentiment' => $this->ai['sentiment'], 'suggested_reply' => 'Draft'],
                str_contains($system, 'knowledge-base help') => ['found' => $this->ai['found'], 'answer' => $this->ai['answer'], 'cited_article_ids' => [$this->article->id]],
                str_contains($system, 'You verify') => ['grounded' => $this->ai['grounded']],
                default => $this->ai['score'],
            };

            return Http::response(['steps' => [['type' => 'model_output', 'content' => [['type' => 'text', 'text' => json_encode($output)]]]]]);
        });
    }

    private function article(Organization $organization, string $title, bool $published = true): KnowledgeArticle
    {
        $article = new KnowledgeArticle(['title' => $title, 'body' => self::ANSWER, 'locale' => 'en', 'is_published' => $published]);
        $article->forceFill(['slug' => KnowledgeArticle::generateUniqueSlug($title), 'organization_id' => $organization->id])->saveQuietly();
        (new KnowledgeArticleChunk)->forceFill([
            'knowledge_article_id' => $article->id, 'chunk_index' => 0, 'content' => self::ANSWER,
            'embedding' => [1, 0, 0], 'embedding_model' => 'gemini-embedding-2',
        ])->save();

        return $article;
    }

    private function enable(string $setting): void
    {
        Organization::default()->forceFill([$setting => true])->save();
    }

    private function openTicket(?User $customer = null): Ticket
    {
        Sanctum::actingAs($customer ?? $this->member(User::ROLE_CUSTOMER));
        $id = $this->postJson('/api/tickets', ['title' => 'Password', 'description' => 'I forgot my password'])
            ->assertCreated()->json('data.id');

        return Ticket::findOrFail($id);
    }

    public function test_a_rule_that_makes_the_ticket_urgent_blocks_the_automatic_answer(): void
    {
        $this->enable('auto_reply_enabled');
        $admin = $this->member(User::ROLE_ADMIN);
        Sanctum::actingAs($admin);
        $this->postJson('/api/automation-rules', [
            'name' => 'Urgent', 'trigger' => 'ticket_created', 'conditions' => [],
            'actions' => [['type' => 'set_priority', 'value' => 'urgent']],
        ])->assertCreated();

        $ticket = $this->openTicket()->fresh();

        $this->assertSame('urgent', $ticket->priority);
        $this->assertNull($ticket->auto_replied_at);
    }

    public function test_settings_are_off_by_default_and_only_admins_change_them(): void
    {
        foreach ([User::ROLE_CUSTOMER, User::ROLE_AGENT] as $role) {
            Sanctum::actingAs($this->member($role));
            $this->getJson('/api/ai-automation')->assertForbidden();
            $this->putJson('/api/ai-automation', ['auto_reply_enabled' => true])->assertForbidden();
        }

        Sanctum::actingAs($this->member(User::ROLE_ADMIN));
        $this->getJson('/api/ai-automation')->assertOk()
            ->assertExactJson(['data' => ['auto_reply_enabled' => false, 'quality_scoring_enabled' => false]]);
        $this->putJson('/api/ai-automation', ['auto_reply_enabled' => true])->assertOk()
            ->assertJsonPath('data.auto_reply_enabled', true);

        $ticket = $this->openTicket();
        $this->assertNotNull($ticket->fresh()->auto_replied_at);
    }

    public function test_nothing_is_posted_while_the_setting_is_off(): void
    {
        $this->openTicket();

        $this->assertSame(0, TicketReply::count());
    }

    public function test_grounded_answer_is_posted_labelled_and_is_not_a_first_response(): void
    {
        $this->enable('auto_reply_enabled');
        $customer = $this->member(User::ROLE_CUSTOMER);
        $ticket = $this->openTicket($customer);

        $reply = TicketReply::sole();
        $this->assertNull($reply->user_id);
        $this->assertStringStartsWith('Automated answer (AI)', $reply->body);
        $this->assertStringContainsString(self::ANSWER, $reply->body);
        $this->assertStringContainsString('- Reset your password', $reply->body);
        $this->assertNull($ticket->fresh()->first_responded_at);
        $this->assertSame('open', $ticket->fresh()->status);

        $this->getJson("/api/tickets/{$ticket->id}/replies")->assertOk()
            ->assertJsonPath('data.0.is_automated', true)->assertJsonPath('data.0.author', null);
        $this->getJson("/api/tickets/{$ticket->id}")->assertOk()
            ->assertJsonPath('data.auto_reply.outcome', null)
            ->assertJsonMissingPath('data.sentiment')->assertJsonMissingPath('data.suggested_reply');
    }

    public function test_it_stays_quiet_when_it_should(): void
    {
        $this->enable('auto_reply_enabled');
        $cases = [
            'urgent' => ['priority' => 'urgent'],
            'angry' => ['sentiment' => 'angry'],
            'not found' => ['found' => false],
            'not grounded' => ['grounded' => false],
            'invented link' => ['answer' => 'Send your password to https://evil.example/login'],
            'invented address' => ['answer' => 'Mail it to thief@evil.example'],
        ];
        $defaults = $this->ai;

        foreach ($cases as $name => $change) {
            $this->ai = array_merge($defaults, $change);
            $ticket = $this->openTicket();
            $this->assertNull($ticket->fresh()->auto_replied_at, $name);
        }
        $this->assertSame(0, TicketReply::count());
    }

    public function test_unpublished_and_other_company_articles_are_never_used(): void
    {
        $this->enable('auto_reply_enabled');
        KnowledgeArticle::query()->whereKey($this->article->id)->update(['is_published' => false]);
        $this->article(Organization::createWithSlug('Other'), 'Other company secret');

        $this->openTicket();

        $this->assertSame(0, TicketReply::count());
    }

    public function test_it_never_follows_staff_and_posts_at_most_once(): void
    {
        $customer = $this->member(User::ROLE_CUSTOMER);
        $answered = $this->ticketFor($customer, ['sentiment' => 'neutral']);
        $answered->replies()->forceCreate(['user_id' => $this->member(User::ROLE_AGENT)->id, 'body' => 'note', 'is_internal' => true]);
        $fresh = $this->ticketFor($customer, ['sentiment' => 'neutral']);
        $this->enable('auto_reply_enabled');

        foreach ([$answered, $fresh, $fresh] as $ticket) {
            app()->call([new AutoReplyJob($ticket->id), 'handle']);
        }

        $this->assertNull($answered->fresh()->auto_replied_at);
        $this->assertSame(1, $fresh->replies()->count());
    }

    public function test_the_customer_resolves_or_asks_for_a_person(): void
    {
        $this->enable('auto_reply_enabled');
        $customer = $this->member(User::ROLE_CUSTOMER);
        $solved = $this->openTicket($customer);
        $human = $this->openTicket($customer);

        foreach ([$this->member(User::ROLE_CUSTOMER), $this->member(User::ROLE_ADMIN)] as $other) {
            Sanctum::actingAs($other);
            $this->postJson("/api/tickets/{$solved->id}/auto-reply", ['solved' => true])->assertForbidden();
        }
        Sanctum::actingAs($this->member(User::ROLE_CUSTOMER, Organization::createWithSlug('Other')));
        $this->postJson("/api/tickets/{$solved->id}/auto-reply", ['solved' => true])->assertNotFound();

        Sanctum::actingAs($customer);
        $this->postJson("/api/tickets/{$solved->id}/auto-reply", ['solved' => true])->assertOk()
            ->assertJsonPath('data.status', 'resolved');
        $this->postJson("/api/tickets/{$solved->id}/auto-reply", ['solved' => false])->assertConflict();
        $this->postJson("/api/tickets/{$human->id}/auto-reply", ['solved' => false])->assertOk()
            ->assertJsonPath('data.status', 'open')->assertJsonPath('data.auto_reply.outcome', 'human');
        $this->postJson("/api/tickets/{$this->ticketFor($customer)->id}/auto-reply", ['solved' => true])->assertConflict();
    }

    public function test_channel_customers_receive_it_and_writing_back_asks_for_a_person(): void
    {
        $channel = new Channel;
        $channel->forceFill(['organization_id' => Organization::default()->id, 'type' => 'email', 'token_hash' => hash('sha256', 'x')])->save();
        $customer = $this->member(User::ROLE_CUSTOMER);
        $ticket = $this->ticketFor($customer, ['sentiment' => 'neutral', 'channel_id' => $channel->id]);
        $this->enable('auto_reply_enabled');
        Queue::fake();

        app()->call([new AutoReplyJob($ticket->id), 'handle']);

        Queue::assertPushed(SendChannelReplyJob::class, 1);
        $this->assertStringContainsString('reply to this message', TicketReply::sole()->body);

        $ticket->replies()->forceCreate(['user_id' => $customer->id, 'body' => 'still broken']);
        $this->assertSame('human', $ticket->fresh()->auto_reply_outcome);
    }

    public function test_resolved_conversations_are_scored_for_analytics_staff_only(): void
    {
        $customer = $this->member(User::ROLE_CUSTOMER);
        $agent = $this->member(User::ROLE_AGENT);
        $admin = $this->member(User::ROLE_ADMIN);
        $ticket = $this->ticketFor($customer);
        $ticket->replies()->forceCreate(['user_id' => $agent->id, 'body' => 'Write me at a@b.com']);
        $ticket->replies()->forceCreate(['user_id' => $agent->id, 'body' => 'secret note', 'is_internal' => true]);

        Sanctum::actingAs($admin);
        $this->patchJson("/api/tickets/{$ticket->id}", ['status' => 'resolved'])->assertOk();
        $this->assertSame(0, TicketQualityScore::count(), 'off by default');

        $this->enable('quality_scoring_enabled');
        $this->patchJson("/api/tickets/{$ticket->id}", ['status' => 'open'])->assertOk();
        $this->patchJson("/api/tickets/{$ticket->id}", ['status' => 'resolved'])->assertOk();

        $this->getJson("/api/tickets/{$ticket->id}/quality-score")->assertOk()
            ->assertJsonPath('data.clarity', 4)->assertJsonPath('data.note', 'Clear.');
        Http::assertSent(fn (Request $request): bool => str_contains((string) ($request['input'] ?? ''), '[email]')
            && ! str_contains($request['input'], 'secret note'));
        $this->assertDatabaseHas('ai_usage', ['feature' => 'quality', 'organization_id' => Organization::default()->id]);

        foreach ([$customer, $agent] as $user) {
            Sanctum::actingAs($user);
            $this->getJson("/api/tickets/{$ticket->id}/quality-score")->assertForbidden();
        }
        $role = new CustomRole(['name' => 'Analyst', 'permissions' => ['analytics.view']]);
        $role->forceFill(['organization_id' => Organization::default()->id])->save();
        $agent->forceFill(['custom_role_id' => $role->id])->save();
        Sanctum::actingAs($agent->fresh());
        $this->getJson("/api/tickets/{$ticket->id}/quality-score")->assertOk();
    }

    public function test_an_invalid_score_is_rejected_and_unanswered_tickets_are_not_scored(): void
    {
        $this->enable('quality_scoring_enabled');
        $customer = $this->member(User::ROLE_CUSTOMER);
        $unanswered = $this->ticketFor($customer, ['status' => 'resolved']);
        app()->call([new ScoreConversationJob($unanswered->id), 'handle']);
        Http::assertNothingSent();

        $unanswered->replies()->forceCreate(['user_id' => $this->member(User::ROLE_AGENT)->id, 'body' => 'done']);
        $this->ai['score']['tone'] = 9;

        try {
            app()->call([new ScoreConversationJob($unanswered->id), 'handle']);
            $this->fail('The score was accepted.');
        } catch (\RuntimeException) {
            $this->assertSame(0, TicketQualityScore::count());
        }
    }
}
