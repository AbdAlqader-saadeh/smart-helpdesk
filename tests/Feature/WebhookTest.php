<?php

namespace Tests\Feature;

use App\Jobs\DeliverWebhookJob;
use App\Models\Organization;
use App\Models\User;
use App\Models\Webhook;
use App\Support\SafeUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    public function test_only_public_https_addresses_are_accepted(): void
    {
        foreach (['http://8.8.8.8/x', 'https://127.0.0.1/x', 'https://10.0.0.5/x', 'https://169.254.169.254/latest', 'https://100.64.0.1/', 'https://[::1]/', 'https://localhost/x'] as $url) {
            $this->assertNull(SafeUrl::options($url), $url);
        }
        $this->assertNotNull(SafeUrl::options('https://8.8.8.8/hook'));

        Sanctum::actingAs($this->member(User::ROLE_ADMIN));
        $this->postJson('/api/webhooks', ['type' => 'generic', 'url' => 'https://127.0.0.1/', 'events' => ['ticket.created']])
            ->assertUnprocessable();
        Sanctum::actingAs($this->member(User::ROLE_AGENT));
        $this->getJson('/api/webhooks')->assertForbidden();
    }

    public function test_events_reach_only_the_same_company_signed_and_without_internal_data(): void
    {
        Queue::fake();
        Sanctum::actingAs($this->member(User::ROLE_ADMIN));
        $secret = $this->postJson('/api/webhooks', ['type' => 'generic', 'url' => 'https://8.8.8.8/hook', 'events' => Webhook::EVENTS])
            ->assertCreated()->assertJsonMissingPath('data.url')->json('secret');

        $other = Organization::createWithSlug('Other');
        $this->ticketFor($this->member(User::ROLE_CUSTOMER, $other));
        Queue::assertNotPushed(DeliverWebhookJob::class);

        $ticket = $this->ticketFor($this->member(User::ROLE_CUSTOMER), ['suggested_reply' => 'SECRET-DRAFT']);
        $ticket->replies()->forceCreate(['user_id' => $ticket->user_id, 'body' => 'SECRET-NOTE', 'is_internal' => true]);
        Queue::assertPushed(DeliverWebhookJob::class, 1);

        Http::fake();
        $job = Queue::pushed(DeliverWebhookJob::class)->first();
        $job->handle();

        Http::assertSent(function ($request) use ($secret) {
            $expected = 'sha256='.hash_hmac('sha256', $request->header('X-Relay-Timestamp')[0].'.'.$request->body(), $secret);

            return $request->header('X-Relay-Signature')[0] === $expected
                && ! str_contains($request->body(), 'SECRET');
        });
    }
}
