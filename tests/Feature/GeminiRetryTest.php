<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiRetryTest extends TestCase
{
    public function test_only_a_busy_gemini_is_asked_again_and_not_forever(): void
    {
        $gemini = rtrim(config('services.gemini.base_url'), '/').'/interactions';
        $sent = [];
        Http::fake(function ($request) use (&$sent) {
            $sent[] = $request->url();

            return Http::response([], str_contains($request->url(), 'quota') ? 429 : 503);
        });

        $this->assertSame(503, Http::post($gemini)->status());
        $this->assertCount(3, $sent);

        Http::post($gemini.'?quota');
        Http::post('https://other.example.test/hook');
        $this->assertCount(5, $sent);
    }
}
