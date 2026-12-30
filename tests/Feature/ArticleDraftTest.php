<?php

namespace Tests\Feature;

use App\Models\CustomRole;
use App\Models\KnowledgeArticle;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class ArticleDraftTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        config(['services.gemini.key' => 'test-key', 'security.redact_pii' => false]);
    }

    private function fakeDraft(string $body): void
    {
        Http::fake(['*' => Http::response(['status' => 'completed', 'steps' => [['type' => 'model_output', 'content' => [[
            'type' => 'text',
            'text' => json_encode(['title' => 'Fixing the printer', 'body' => $body, 'locale' => 'en']),
        ]]]]])]);
    }

    public function test_a_resolved_ticket_becomes_an_unpublished_draft_without_personal_data(): void
    {
        $this->fakeDraft('Restart the spooler. Contact leak@x.com');
        $customer = $this->member(User::ROLE_CUSTOMER);
        $customer->forceFill(['name' => 'Samira Haddad'])->save();
        $admin = $this->member(User::ROLE_ADMIN);
        $ticket = $this->ticketFor($customer, ['status' => 'resolved', 'suggested_reply' => 'SUGGESTED']);
        $ticket->forceFill(['description' => 'I am Samira, mail samira@x.com or call 0791234567'])->save();
        $ticket->replies()->forceCreate(['user_id' => $admin->id, 'body' => 'INTERNALSECRET', 'is_internal' => true]);
        $ticket->replies()->forceCreate(['user_id' => $admin->id, 'body' => 'Hi Haddad, restart the spooler']);

        Sanctum::actingAs($admin);
        $this->postJson("/api/tickets/{$ticket->id}/article-draft")
            ->assertCreated()
            ->assertJsonPath('data.is_published', false)
            ->assertJsonPath('data.body', 'Restart the spooler. Contact [email]');

        Http::assertSent(function ($request): bool {
            $body = $request->body();

            return str_contains($body, 'restart the spooler')
                && ! preg_match('/Samira|Haddad|samira@x\.com|0791234567|INTERNALSECRET|SUGGESTED/', $body);
        });
        $this->assertDatabaseHas('ai_usage', ['feature' => 'article_draft', 'organization_id' => $admin->organization_id]);
        $this->assertSame(1, KnowledgeArticle::count());
    }

    public function test_it_needs_the_permission_a_finished_ticket_and_the_same_company(): void
    {
        $this->fakeDraft('x');
        $customer = $this->member(User::ROLE_CUSTOMER);
        $ticket = $this->ticketFor($customer, ['status' => 'resolved']);
        $url = "/api/tickets/{$ticket->id}/article-draft";

        Sanctum::actingAs($customer);
        $this->postJson($url)->assertForbidden();

        $agent = $this->member(User::ROLE_AGENT);
        Sanctum::actingAs($agent);
        $this->postJson($url)->assertForbidden();

        $role = new CustomRole(['name' => 'Writer', 'permissions' => ['knowledge.manage']]);
        $role->forceFill(['organization_id' => $agent->organization_id])->save();
        $agent->forceFill(['custom_role_id' => $role->id])->save();
        $open = $this->ticketFor($customer);
        $this->postJson("/api/tickets/{$open->id}/article-draft")->assertUnprocessable();

        Sanctum::actingAs($this->member(User::ROLE_ADMIN, Organization::createWithSlug('Other')));
        $this->postJson($url)->assertNotFound();

        Http::assertNothingSent();
        $this->assertSame(0, KnowledgeArticle::count());

        Sanctum::actingAs($agent->fresh());
        $this->postJson($url)->assertCreated();
    }

    public function test_an_ai_failure_saves_nothing(): void
    {
        Http::fake(['*' => Http::response([], 500)]);
        $ticket = $this->ticketFor($this->member(User::ROLE_CUSTOMER), ['status' => 'closed']);

        Sanctum::actingAs($this->member(User::ROLE_ADMIN));
        $this->postJson("/api/tickets/{$ticket->id}/article-draft")->assertServiceUnavailable();
        $this->assertSame(0, KnowledgeArticle::count());
    }
}
