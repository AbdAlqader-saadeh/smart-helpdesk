<?php

namespace Tests\Feature;

use App\Jobs\SendHighPriorityTicketNotificationJob;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeArticleChunk;
use App\Models\Organization;
use App\Models\Ticket;
use App\Models\User;
use App\Services\KnowledgeBaseService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrganizationIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Organization $acme;

    private Organization $globex;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        $this->acme = Organization::createWithSlug('Acme');
        $this->globex = Organization::createWithSlug('Globex');
    }

    private function member(Organization $organization, string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'organization_id' => $organization->id])->save();

        return $user;
    }

    private function ticket(User $owner, array $attributes = []): Ticket
    {
        $ticket = new Ticket(['title' => 'Printer', 'description' => 'It is broken']);
        $ticket->forceFill(array_merge(['user_id' => $owner->id, 'embedding' => [1.0, 0.0]], $attributes))->save();

        return $ticket;
    }

    private function article(Organization $organization, string $slug): KnowledgeArticle
    {
        $article = new KnowledgeArticle(['title' => $slug, 'body' => 'body', 'locale' => 'en', 'is_published' => true]);
        $article->forceFill(['slug' => $slug, 'organization_id' => $organization->id])->save();

        (new KnowledgeArticleChunk)->forceFill([
            'knowledge_article_id' => $article->id,
            'chunk_index' => 0,
            'content' => "secret of {$slug}",
            'embedding' => [1.0, 0.0],
            'embedding_model' => 'gemini-embedding-2',
        ])->save();

        return $article;
    }

    public function test_staff_and_admins_cannot_reach_another_organizations_tickets(): void
    {
        $foreign = $this->ticket($this->member($this->globex, User::ROLE_CUSTOMER));

        foreach ([User::ROLE_AGENT, User::ROLE_ADMIN] as $role) {
            Sanctum::actingAs($this->member($this->acme, $role));

            $this->getJson('/api/tickets')->assertOk()->assertJsonCount(0, 'data');
            $this->getJson("/api/tickets/{$foreign->id}")->assertNotFound();
            $this->patchJson("/api/tickets/{$foreign->id}", ['status' => 'closed'])->assertNotFound();
            $this->deleteJson("/api/tickets/{$foreign->id}")->assertNotFound();
            $this->getJson("/api/tickets/{$foreign->id}/similar")->assertNotFound();
            $this->postJson("/api/tickets/{$foreign->id}/summarize")->assertNotFound();
            $this->getJson("/api/tickets/{$foreign->id}/replies")->assertNotFound();
            $this->postJson("/api/tickets/{$foreign->id}/replies", ['body' => 'hi'])->assertNotFound();
        }

        $this->assertSame('open', $foreign->fresh()->status ?? 'open');
    }

    public function test_similar_tickets_stay_inside_the_organization(): void
    {
        $mine = $this->member($this->acme, User::ROLE_CUSTOMER);
        $source = $this->ticket($mine);
        $sibling = $this->ticket($mine);
        $this->ticket($this->member($this->globex, User::ROLE_CUSTOMER));

        Sanctum::actingAs($this->member($this->acme, User::ROLE_AGENT));

        $this->getJson("/api/tickets/{$source->id}/similar")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $sibling->id);
    }

    public function test_knowledge_base_is_private_to_each_organization(): void
    {
        Config::set('services.gemini.key', 'fake');
        Config::set('services.gemini.embedding_dimensions', 2);
        Http::fake(['*' => Http::response(['embedding' => ['values' => [1, 0]]])]);

        $this->article($this->acme, 'acme-guide');
        $foreign = $this->article($this->globex, 'globex-guide');

        $chunks = app(KnowledgeBaseService::class)->retrieveRelevantChunks('anything', $this->acme->id);
        $this->assertSame(['secret of acme-guide'], array_column($chunks, 'content'));

        Sanctum::actingAs($this->member($this->acme, User::ROLE_ADMIN));
        $this->getJson('/api/knowledge-articles')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/knowledge-articles/{$foreign->id}")->assertNotFound();
        $this->patchJson("/api/knowledge-articles/{$foreign->id}", ['title' => 'Hijacked'])->assertNotFound();
        $this->deleteJson("/api/knowledge-articles/{$foreign->id}")->assertNotFound();
    }

    public function test_alerts_only_reach_the_tickets_organization(): void
    {
        Config::set('services.telegram.bot_token', 'token');
        Config::set('services.telegram.chat_id', 'env-chat');
        Http::fake(['*' => Http::response(['ok' => true])]);

        $ticket = $this->ticket($this->member($this->acme, User::ROLE_CUSTOMER), ['priority' => 'urgent']);
        $agent = $this->member($this->acme, User::ROLE_AGENT);
        $this->member($this->globex, User::ROLE_AGENT);

        $mailer = Mail::mailer('array');
        $mailer->getSymfonyTransport()->flush();

        (new SendHighPriorityTicketNotificationJob($ticket))->handle();

        $messages = $mailer->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $this->assertSame($agent->email, $messages[0]->getOriginalMessage()->getTo()[0]->getAddress());
        // The .env chat belongs to the default organization only.
        Http::assertNothingSent();
    }

    public function test_registration_opens_or_joins_an_organization(): void
    {
        $base = ['password' => 'StrongPassword123!', 'password_confirmation' => 'StrongPassword123!'];

        $this->postJson('/api/register', $base + ['name' => 'Owner', 'email' => 'o@x.test', 'company_name' => 'شركة النور'])
            ->assertCreated()
            ->assertJsonPath('user.role', User::ROLE_ADMIN)
            ->assertJsonPath('user.organization.name', 'شركة النور');

        $this->postJson('/api/register', $base + ['name' => 'Buyer', 'email' => 'b@x.test', 'organization' => 'acme'])
            ->assertCreated()
            ->assertJsonPath('user.role', User::ROLE_CUSTOMER)
            ->assertJsonPath('user.organization.slug', 'acme');

        $this->postJson('/api/register', $base + ['name' => 'Solo', 'email' => 's@x.test'])
            ->assertCreated()
            ->assertJsonPath('user.organization.slug', Organization::DEFAULT_SLUG);

        // Nobody can become admin of an existing organization.
        $this->postJson('/api/register', $base + ['name' => 'Evil', 'email' => 'e@x.test', 'organization' => 'acme', 'company_name' => 'Acme'])
            ->assertUnprocessable();

        $this->get('/register/acme')->assertOk()->assertSee('data-organization="acme"', false);
        $this->get('/register/missing')->assertNotFound();
    }

    public function test_database_seeder_works_with_organizations(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(Organization::default()->id, KnowledgeArticle::query()->firstOrFail()->organization_id);
    }
}
