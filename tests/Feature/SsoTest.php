<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\SsoConnection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class SsoTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    private const ISSUER = 'https://id.example.test';

    private array $claims = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['security.allow_private_webhooks' => true]); // no DNS lookups in tests
        Http::fake([
            '*/.well-known/openid-configuration' => Http::response(['issuer' => self::ISSUER, 'authorization_endpoint' => self::ISSUER.'/auth', 'token_endpoint' => self::ISSUER.'/token']),
            '*/token' => fn () => Http::response(['id_token' => 'h.'.rtrim(strtr(base64_encode(json_encode($this->claims)), '+/', '-_'), '=').'.s']),
        ]);
    }

    /** Start a sign-in, then answer as the provider would with these claims. */
    private function signIn(Organization $company, array $claims)
    {
        $location = $this->get("/sso/{$company->slug}")->assertRedirect()->headers->get('Location');
        parse_str(parse_url($location, PHP_URL_QUERY), $query);
        $this->claims = $claims + ['iss' => self::ISSUER, 'aud' => 'client', 'exp' => time() + 60, 'nonce' => $query['nonce'], 'email_verified' => true];

        return $this->get("/sso/callback?code=abc&state={$query['state']}");
    }

    public function test_only_a_verified_member_of_that_company_signs_in(): void
    {
        $company = Organization::createWithSlug('Nour');
        $connection = new SsoConnection(['issuer' => self::ISSUER, 'client_id' => 'client', 'client_secret' => 'secret']);
        $connection->forceFill(['organization_id' => $company->id])->save();
        $member = $this->member(User::ROLE_AGENT, $company);
        $outsider = $this->member(User::ROLE_ADMIN, Organization::createWithSlug('Other'));

        $this->signIn($company, ['email' => $outsider->email])->assertRedirect('/sso?failed=1');
        $this->signIn($company, ['email' => $member->email, 'email_verified' => false])->assertRedirect('/sso?failed=1');
        $this->signIn($company, ['email' => $member->email, 'aud' => 'someone-else'])->assertRedirect('/sso?failed=1');
        $this->signIn($company, ['email' => $member->email, 'nonce' => 'replayed'])->assertRedirect('/sso?failed=1');
        $this->assertSame(0, $member->tokens()->count() + $outsider->tokens()->count());

        $this->signIn($company, ['email' => $member->email])->assertOk()->assertSee('data-token', false);
        $this->assertSame(1, $member->tokens()->count());
        $this->get('/sso/callback?code=abc&state=forged')->assertRedirect('/sso?failed=1');
    }
}
