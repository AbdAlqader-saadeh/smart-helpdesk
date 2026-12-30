<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class WidgetTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    public function test_a_visitor_leaves_a_message_and_only_the_widget_page_may_be_framed(): void
    {
        Queue::fake();
        $company = Organization::createWithSlug('Nour');
        Sanctum::actingAs($this->member(User::ROLE_ADMIN, $company));
        $url = $this->putJson('/api/channels/widget')->assertOk()->json('url');
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->app['auth']->forgetGuards();

        $page = $this->get("/widget/{$query['key']}")->assertOk()->assertSee('Nour');
        $this->assertNull($page->headers->get('X-Frame-Options'));
        $this->assertStringContainsString('frame-ancestors *', $page->headers->get('Content-Security-Policy'));
        $this->assertSame('DENY', $this->get('/login')->headers->get('X-Frame-Options'));

        $existing = $this->member(User::ROLE_CUSTOMER, $company);
        $payload = ['name' => 'V', 'message' => 'Where is my order?'];
        $new = $this->postJson("/api/widget/{$query['key']}/messages", $payload + ['email' => 'v@x.test'])->assertCreated()->json();
        $this->postJson("/api/widget/{$query['key']}/messages", $payload + ['email' => $existing->email])->assertCreated()->assertExactJson($new);
        $this->assertSame(2, Ticket::where('organization_id', $company->id)->count());

        $this->get('/widget/wrong')->assertNotFound();
        $this->postJson('/api/widget/wrong/ask', ['question' => 'hello'])->assertNotFound();
    }
}
