<?php

namespace Tests\Feature;

use App\Jobs\AnalyzeTicketJob;
use App\Jobs\SendHighPriorityTicketNotificationJob;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AiTicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_pages_render_arabic_rtl_when_requested_via_query_or_cookie(): void
    {
        foreach (['/', '/login', '/register', '/dashboard', '/tickets/1'] as $path) {
            $response = $this->get("{$path}?lang=ar");
            $response->assertOk()
                ->assertSee('lang="ar"', false)
                ->assertSee('dir="rtl"', false)
                ->assertSee('IBM+Plex+Sans+Arabic', false)
                ->assertPlainCookie('helpdesk_locale', 'ar');
        }

        $this->get('/')->assertOk()->assertSee('lang="en"', false)->assertSee('dir="ltr"', false);

        $this->withUnencryptedCookie('helpdesk_locale', 'ar')
            ->get('/')
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('عالج تذاكر الدعم قبل أن تتراكم.');

        $this->withUnencryptedCookie('helpdesk_locale', 'ar')
            ->get('/?lang=en')
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false)
            ->assertPlainCookie('helpdesk_locale', 'en');
    }

    public function test_api_returns_arabic_validation_auth_and_payload_errors(): void
    {
        $registerResponse = $this->withHeaders([
            'X-Locale' => 'ar',
        ])->postJson('/api/register', [
            'name' => 'أ',
            'email' => 'not-an-email',
            'password' => '12',
            'password_confirmation' => '99',
            'role' => User::ROLE_ADMIN,
        ]);

        $registerResponse->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password', 'role']);
        $this->assertStringContainsString('غير مسموح', (string) $registerResponse->json('errors.role.0'));
        $this->assertStringContainsString('كلمة المرور', (string) $registerResponse->json('errors.password.0'));

        $loginResponse = $this->withHeaders([
            'Accept-Language' => 'ar-SA,ar;q=0.9',
        ])->postJson('/api/login', [
            'email' => 'missing@example.com',
            'password' => '123456',
        ]);

        $loginResponse->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'بيانات الدخول غير صحيحة.');

        $customer = User::factory()->create();
        $customer->forceFill(['role' => User::ROLE_CUSTOMER])->save();
        Sanctum::actingAs($customer);

        $ticketResponse = $this->withHeaders([
            'Accept-Language' => 'ar',
        ])->postJson('/api/tickets', [
            'title' => 'أب',
            'description' => '',
            'status' => 'open',
        ]);

        $ticketResponse->assertUnprocessable();
        $this->assertStringContainsString('غير مسموح', (string) $ticketResponse->json('errors.status.0'));
        $this->assertStringContainsString('الوصف', (string) $ticketResponse->json('errors.description.0'));

        Config::set('security.max_request_bytes', 100);
        $this->withHeaders([
            'X-Locale' => 'ar',
        ])->postJson('/api/login', [
            'email' => 'big@example.com',
            'password' => str_repeat('X', 200),
        ])->assertStatus(413)
            ->assertJsonPath('message', 'حجم الطلب أكبر من الحد المسموح.');
    }

    public function test_ai_triage_supports_arabic_category_and_suggested_reply(): void
    {
        Queue::fake();
        Config::set('services.gemini.key', 'test-gemini-key');
        Config::set('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1');

        $customer = User::factory()->create();
        $customer->forceFill(['role' => User::ROLE_CUSTOMER])->save();
        $ticket = Ticket::forceCreate([
            'user_id' => $customer->id,
            'title' => 'فشل الدفع عند إتمام الطلب',
            'description' => 'يظهر خطأ 502 عند الدفع ببطاقة فيزا.',
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1/interactions' => Http::response([
                'status' => 'completed',
                'steps' => [[
                    'type' => 'model_output',
                    'content' => [[
                        'type' => 'text',
                        'text' => json_encode([
                            'category' => 'المدفوعات',
                            'priority' => 'urgent',
                            'sentiment' => 'angry',
                            'suggested_reply' => 'نعتذر عن هذا الخلل المؤقت، فريق المدفوعات يتابع المشكلة حالياً.',
                        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    ]],
                ]],
            ], 200),
        ]);

        (new AnalyzeTicketJob($ticket))->handle($this->app->make(AiTicketService::class));

        $ticket->refresh();
        $this->assertSame('المدفوعات', $ticket->category);
        $this->assertSame('urgent', $ticket->priority);
        $this->assertSame('نعتذر عن هذا الخلل المؤقت، فريق المدفوعات يتابع المشكلة حالياً.', $ticket->suggested_reply);

        Http::assertSent(fn (HttpClientRequest $req): bool => str_contains((string) $req['system_instruction'], 'Modern Standard Arabic')
            && str_contains((string) $req['input'], 'فشل الدفع'));

        Queue::assertPushed(SendHighPriorityTicketNotificationJob::class);
    }

    public function test_arabic_ticket_sends_rtl_arabic_email_and_safe_arabic_telegram_alert(): void
    {
        Config::set('mail.default', 'array');
        Config::set('services.telegram.bot_token', '123:SECRET_BOT');
        Config::set('services.telegram.chat_id', '-100555');
        Config::set('services.telegram.base_url', 'https://api.telegram.org');

        $customer = User::factory()->create(['email' => 'secret.customer@example.com']);
        $customer->forceFill(['role' => User::ROLE_CUSTOMER])->save();
        $agent = User::factory()->create(['email' => 'agent@example.com']);
        $agent->forceFill(['role' => User::ROLE_AGENT])->save();

        $ticket = Ticket::forceCreate([
            'user_id' => $customer->id,
            'title' => 'تسريب كلمة مرور حسابي',
            'description' => 'كلمة المرور السرية هي Secret123456',
            'status' => 'open',
            'priority' => 'urgent',
            'category' => 'الأمان',
            'suggested_reply' => 'مسودة داخلية سرية',
        ]);

        Http::fake([
            'https://api.telegram.org/bot123:SECRET_BOT/sendMessage' => Http::response(['ok' => true], 200),
        ]);

        $mailer = Mail::mailer('array');
        $mailer->getSymfonyTransport()->flush();

        app()->setLocale('en');
        (new SendHighPriorityTicketNotificationJob($ticket))->handle();
        $this->assertSame('en', app()->getLocale());

        $sent = $mailer->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $rawEmail = $sent[0]->getOriginalMessage();
        $this->assertStringContainsString('تذكرة #'.$ticket->id, $rawEmail->getSubject());
        $this->assertStringContainsString('dir="rtl"', (string) $rawEmail->getHtmlBody());
        $this->assertStringContainsString('عاجلة', (string) $rawEmail->getHtmlBody());

        Http::assertSent(function (HttpClientRequest $req) use ($ticket): bool {
            $text = (string) $req['text'];

            return str_contains($text, "تذكرة #{$ticket->id}")
                && str_contains($text, 'الأولوية: عاجلة')
                && str_contains($text, 'التصنيف: الأمان')
                && str_contains($text, 'الحالة: مفتوحة')
                && ! str_contains($text, 'Secret123456')
                && ! str_contains($text, 'تسريب كلمة مرور حسابي')
                && ! str_contains($text, 'مسودة داخلية سرية')
                && ! str_contains($text, 'secret.customer@example.com');
        });
    }
}
