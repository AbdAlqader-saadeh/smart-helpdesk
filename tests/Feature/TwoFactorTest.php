<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PragmaRX\Google2FA\Google2FA;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    public function test_enable_then_login_needs_a_fresh_code_or_an_unused_recovery_code(): void
    {
        $user = $this->member(User::ROLE_AGENT);
        Sanctum::actingAs($user);
        $this->postJson('/api/two-factor', ['password' => 'wrong'])->assertUnprocessable();
        $secret = $this->postJson('/api/two-factor', ['password' => 'password'])->assertOk()->json('secret');
        $this->assertNotSame($secret, DB::table('users')->where('id', $user->id)->value('two_factor_secret'));

        $code = (new Google2FA)->getCurrentOtp($secret);
        $recovery = $this->postJson('/api/two-factor/confirm', ['code' => $code])->assertOk()->json('recovery_codes');
        $this->assertCount(8, $recovery);

        $this->app['auth']->forgetGuards();
        $login = ['email' => $user->email, 'password' => 'password'];
        $this->postJson('/api/login', $login)->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->postJson('/api/login', $login + ['code' => $code])->assertUnprocessable(); // already used
        $this->postJson('/api/login', $login + ['code' => $recovery[0]])->assertOk()
            ->assertJsonMissingPath('user.two_factor_secret')
            ->assertJsonMissingPath('user.two_factor_recovery_codes');
        $this->postJson('/api/login', $login + ['code' => $recovery[0]])->assertUnprocessable();
    }

    public function test_disabling_needs_the_password(): void
    {
        $user = $this->member(User::ROLE_CUSTOMER);
        $user->forceFill(['two_factor_secret' => 'ABCDEFGHIJKLMNOP', 'two_factor_confirmed_at' => now()])->save();
        Sanctum::actingAs($user);

        $this->deleteJson('/api/two-factor', ['password' => 'wrong'])->assertUnprocessable();
        $this->deleteJson('/api/two-factor', ['password' => 'password'])->assertNoContent();
        $this->assertFalse($user->fresh()->hasTwoFactor());
    }
}
