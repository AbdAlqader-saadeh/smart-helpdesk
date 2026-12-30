<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class VoiceTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    public function test_only_a_signed_in_user_can_turn_real_audio_into_text(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake(['*/interactions' => Http::response([
            'status' => 'completed',
            'usage' => ['total_input_tokens' => 50, 'total_output_tokens' => 5],
            'steps' => [['type' => 'model_output', 'content' => [['type' => 'text', 'text' => ' الطابعة لا تعمل ']]]],
        ])]);
        // A minimal WAV file, so the server detects it from the bytes.
        $wav = 'RIFF'.pack('V', 36).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 8000, 1, 8).'data'.pack('V', 0);
        // A real upload, not UploadedFile::fake(), which guesses the type from the name.
        $upload = function (string $name, string $content): UploadedFile {
            $path = tempnam(sys_get_temp_dir(), 'voice');
            file_put_contents($path, $content);

            return new UploadedFile($path, $name, null, null, true);
        };
        $send = fn (UploadedFile $file) => $this->post('/api/transcribe', ['audio' => $file], ['Accept' => 'application/json']);

        $send($upload('a.wav', $wav))->assertUnauthorized();

        $user = $this->member(User::ROLE_CUSTOMER);
        Sanctum::actingAs($user);
        $send($upload('a.webm', '<?php echo 1;'))->assertUnprocessable();
        $send($upload('a.wav', $wav))->assertOk()->assertJsonPath('data.text', 'الطابعة لا تعمل');

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['input'][1]['mime_type'] === 'audio/wav' && $request['store'] === false);
        $this->assertDatabaseHas('ai_usage', ['feature' => 'voice', 'organization_id' => $user->organization_id, 'input_tokens' => 50]);
    }
}
