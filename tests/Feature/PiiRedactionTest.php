<?php

namespace Tests\Feature;

use App\Services\AiTicketService;
use App\Support\PiiRedactor;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PiiRedactionTest extends TestCase
{
    public function test_personal_details_are_removed_before_reaching_the_model(): void
    {
        $this->assertSame(
            'Mail [email], card [card], call [phone] or [phone]. Order 1234567890123 on 2026-12-30.',
            PiiRedactor::redact('Mail a.b@x.com, card 4111 1111 1111 1111, call +962 79 123 4567 or 0791234567. Order 1234567890123 on 2026-12-30.'),
        );

        config(['services.gemini.key' => 'k']);
        Http::fake(['*' => Http::response([], 500)]);
        rescue(fn () => app(AiTicketService::class)->analyze('Help me@x.com', 'My number is 0791234567'), report: false);

        Http::assertSent(fn ($request) => ! str_contains($request->body(), 'me@x.com') && ! str_contains($request->body(), '0791234567'));
    }
}
