<?php

namespace Tests\Feature;

use App\Jobs\SendChannelReplyJob;
use App\Models\Channel;
use App\Models\Organization;
use App\Models\Ticket;
use App\Models\User;
use App\Services\InboundMessages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class ChannelTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    private Organization $company;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        $this->company = Organization::createWithSlug('Nour');
    }

    private function connect(string $type, array $credentials = []): array
    {
        Sanctum::actingAs($this->member(User::ROLE_ADMIN, $this->company));
        $response = $this->putJson("/api/channels/{$type}", $credentials)->assertOk()->json();
        $this->app['auth']->forgetGuards();

        return [parse_url($response['url'], PHP_URL_PATH), $response];
    }

    public function test_email_opens_a_ticket_once_and_only_the_signed_tag_threads(): void
    {
        [$url] = $this->connect('email');
        $mail = ['from' => 'Sami@Example.com', 'from_name' => 'Sami', 'subject' => 'Cannot pay', 'text' => 'Card fails', 'message_id' => 'm1'];

        $this->postJson($url, $mail)->assertOk();
        $this->postJson($url, $mail)->assertOk(); // redelivery
        $this->assertSame(1, Ticket::count());
        $ticket = Ticket::first();
        $this->assertSame($this->company->id, $ticket->organization_id);
        $this->assertSame('sami@example.com', $ticket->user->email);

        $this->postJson($url, ['message_id' => 'm2', 'subject' => 'Re: '.InboundMessages::threadTag($ticket)] + $mail)->assertOk();
        $this->assertSame(1, $ticket->replies()->count());

        // A guessed tag opens a new ticket instead of writing into this one.
        $this->postJson($url, ['message_id' => 'm3', 'subject' => "Re: [#{$ticket->id}-0000000000]"] + $mail)->assertOk();
        $this->assertSame(1, $ticket->replies()->count());
        $this->assertSame(2, Ticket::count());
    }

    public function test_forged_staff_or_foreign_addresses_and_unknown_urls_are_refused(): void
    {
        [$url] = $this->connect('email');
        $agent = $this->member(User::ROLE_AGENT, $this->company);
        $foreign = $this->member(User::ROLE_CUSTOMER);

        foreach ([$agent->email, $foreign->email, 'not-an-email'] as $i => $from) {
            $this->postJson($url, ['from' => $from, 'text' => 'hi', 'message_id' => "x{$i}"])->assertOk();
        }
        $this->assertSame(0, Ticket::count());
        $this->postJson('/api/inbound/wrong-token', [])->assertNotFound();

        [$widget, $response] = $this->connect('widget');
        parse_str(parse_url($response['url'], PHP_URL_QUERY), $query);
        $this->postJson("/api/inbound/{$query['key']}", ['from' => 'a@b.com', 'text' => 'hi'])->assertNotFound();
    }

    public function test_telegram_needs_its_secret_and_staff_replies_go_back(): void
    {
        [$url] = $this->connect('telegram', ['bot_token' => '123:abc']);
        $secret = Channel::first()->credentials['secret'];
        $update = ['update_id' => 1, 'message' => ['chat' => ['id' => 555, 'type' => 'private'], 'from' => ['first_name' => 'Lina'], 'text' => 'Help me']];

        $this->postJson($url, $update)->assertForbidden();
        $this->postJson($url, $update, ['X-Telegram-Bot-Api-Secret-Token' => $secret])->assertOk();
        $this->postJson($url, ['update_id' => 2] + $update, ['X-Telegram-Bot-Api-Secret-Token' => $secret])->assertOk();
        $ticket = Ticket::sole();
        $this->assertSame(1, $ticket->replies()->count()); // same chat, same ticket

        $agent = $this->member(User::ROLE_AGENT, $this->company);
        $ticket->replies()->forceCreate(['user_id' => $agent->id, 'body' => 'note', 'is_internal' => true]);
        Queue::assertNotPushed(SendChannelReplyJob::class);
        $ticket->replies()->forceCreate(['user_id' => $agent->id, 'body' => 'On it']);

        Http::fake();
        Queue::pushed(SendChannelReplyJob::class)->sole()->handle();
        Http::assertSent(fn ($request) => str_contains($request->url(), '/bot123:abc/sendMessage')
            && $request['chat_id'] === '555' && $request['text'] === 'On it');
    }

    public function test_whatsapp_checks_the_signature_and_only_admins_connect(): void
    {
        [$url, $response] = $this->connect('whatsapp', ['phone_number_id' => '99', 'access_token' => 't', 'app_secret' => 'shh']);
        $this->get("{$url}?hub.verify_token={$response['verify_token']}&hub.challenge=42")->assertOk()->assertSee('42');
        $this->get("{$url}?hub.verify_token=no&hub.challenge=42")->assertForbidden();

        $message = ['type' => 'text', 'from' => '96279', 'id' => 'w1', 'text' => ['body' => 'مرحبا']];
        $body = ['entry' => [['changes' => [['value' => ['messages' => [$message]]]]]]];
        $this->postJson($url, $body, ['X-Hub-Signature-256' => 'sha256=bad'])->assertForbidden();
        $this->postJson($url, $body, ['X-Hub-Signature-256' => 'sha256='.hash_hmac('sha256', json_encode($body), 'shh')])->assertOk();
        $this->assertSame(1, Ticket::count());

        Sanctum::actingAs($this->member(User::ROLE_AGENT, $this->company));
        $this->putJson('/api/channels/email')->assertForbidden();
    }
}
