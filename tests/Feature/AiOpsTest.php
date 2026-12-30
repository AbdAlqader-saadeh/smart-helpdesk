<?php

namespace Tests\Feature;

use App\Mcp\HelpdeskServer;
use App\Mcp\Tools\AddInternalNote;
use App\Mcp\Tools\GetTicket;
use App\Models\Organization;
use App\Models\User;
use App\Services\AiTicketService;
use App\Support\AiMeter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class AiOpsTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        config(['services.gemini.key' => 'test-key']);
    }

    private function fakeGemini(): void
    {
        Http::fake(['*/interactions' => Http::response([
            'status' => 'completed',
            'usage' => ['total_input_tokens' => 1000, 'total_output_tokens' => 200, 'total_thought_tokens' => 300],
            'steps' => [['type' => 'model_output', 'content' => [['type' => 'text', 'text' => json_encode([
                'category' => 'billing', 'priority' => 'high', 'sentiment' => 'angry', 'suggested_reply' => 'Sorry.',
            ])]]]],
        ])]);
    }

    public function test_usage_is_recorded_per_company_and_priced_only_when_configured(): void
    {
        $this->fakeGemini();
        $admin = $this->member(User::ROLE_ADMIN);
        $other = Organization::createWithSlug('Other');

        AiMeter::for('triage', $admin->organization_id, fn () => app(AiTicketService::class)->analyze('a', 'b'));
        AiMeter::for('triage', $other->id, fn () => app(AiTicketService::class)->analyze('a', 'b'));

        Sanctum::actingAs($admin);
        $this->getJson('/api/ai-usage')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.calls', 1)
            ->assertJsonPath('data.0.input_tokens', 1000)
            ->assertJsonPath('data.0.output_tokens', 500)
            ->assertJsonPath('data.0.cost_usd', null);

        config(['services.gemini.price_input_per_million' => '1', 'services.gemini.price_output_per_million' => '2']);
        $this->getJson('/api/ai-usage')->assertJsonPath('data.0.cost_usd', 0.002);
    }

    public function test_the_eval_command_fails_when_the_model_misses_the_bar(): void
    {
        $this->fakeGemini(); // the same answer for every case cannot satisfy them all

        $this->artisan('ai:eval', ['--min' => 90])->assertFailed();
        $this->artisan('ai:eval', ['--min' => 0])->assertSuccessful();
    }

    public function test_mcp_tools_stay_inside_the_company(): void
    {
        $agent = $this->member(User::ROLE_AGENT);
        $mine = $this->ticketFor($this->member(User::ROLE_CUSTOMER));
        $theirs = $this->ticketFor($this->member(User::ROLE_CUSTOMER, Organization::createWithSlug('Other')), ['title' => 'Foreign']);

        HelpdeskServer::actingAs($agent)->tool(GetTicket::class, ['ticket_id' => $mine->id])->assertOk()->assertSee('Printer');
        HelpdeskServer::actingAs($agent)->tool(GetTicket::class, ['ticket_id' => $theirs->id])->assertHasErrors()->assertDontSee('Foreign');
        HelpdeskServer::actingAs($agent)->tool(AddInternalNote::class, ['ticket_id' => $theirs->id, 'body' => 'x'])->assertHasErrors();
        HelpdeskServer::actingAs($agent)->tool(AddInternalNote::class, ['ticket_id' => $mine->id, 'body' => 'checked'])->assertOk();

        $this->assertDatabaseCount('ticket_replies', 1);
        $this->assertDatabaseHas('ticket_replies', ['is_internal' => true]);
    }

    public function test_an_mcp_token_opens_mcp_only_and_only_for_staff(): void
    {
        $agent = $this->member(User::ROLE_AGENT);
        $session = $agent->createToken('web')->plainTextToken;
        $token = $this->withToken($session)->postJson('/api/mcp-tokens', ['password' => 'password'])->assertCreated()->json('token');
        $list = ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'];

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/mcp', $list)->assertOk()->assertSee('search-tickets');
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/tickets')->assertForbidden();

        $this->app['auth']->forgetGuards();
        $customer = $this->member(User::ROLE_CUSTOMER)->createToken('web')->plainTextToken;
        $this->withToken($customer)->postJson('/mcp', $list)->assertForbidden();
    }
}
