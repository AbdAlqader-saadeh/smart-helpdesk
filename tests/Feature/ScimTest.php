<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\ScimToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class ScimTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    private function scimToken(?Organization $organization = null): string
    {
        $plain = 'scim_'.str_repeat('a', 20).($organization ?? Organization::default())->id;
        (new ScimToken)->forceFill([
            'organization_id' => ($organization ?? Organization::default())->id,
            'token_hash' => ScimToken::hashToken($plain),
        ])->save();

        return $plain;
    }

    private function deactivation(): array
    {
        return ['schemas' => ['urn:ietf:params:scim:api:messages:2.0:PatchOp'], 'Operations' => [['op' => 'Replace', 'path' => 'active', 'value' => 'False']]];
    }

    public function test_only_an_admin_gets_a_token_and_it_is_stored_hashed(): void
    {
        Sanctum::actingAs($this->member(User::ROLE_AGENT));
        $this->postJson('/api/scim-token', ['password' => 'password'])->assertForbidden();

        Sanctum::actingAs($this->member(User::ROLE_ADMIN));
        $this->postJson('/api/scim-token', ['password' => 'wrong'])->assertUnprocessable();
        $token = $this->postJson('/api/scim-token', ['password' => 'password'])->assertCreated()->json('token');

        $this->assertDatabaseHas('scim_tokens', ['token_hash' => hash('sha256', $token)]);
        $this->assertDatabaseMissing('scim_tokens', ['token_hash' => $token]);
        $this->getJson('/api/scim-token')->assertJsonPath('connected', true)->assertDontSee($token);
    }

    public function test_the_bearer_token_is_required(): void
    {
        $this->getJson('/api/scim/v2/Users')->assertUnauthorized();
        $this->withToken('nope')->getJson('/api/scim/v2/Users')->assertUnauthorized();
        $user = $this->member(User::ROLE_ADMIN);
        $this->withToken($user->createToken('x')->plainTextToken)->getJson('/api/scim/v2/Users')->assertUnauthorized();
    }

    public function test_provisioning_creates_customers_only_in_the_tokens_company(): void
    {
        $organization = Organization::createWithSlug('Acme');
        $this->withToken($this->scimToken($organization));
        $this->member(User::ROLE_CUSTOMER);

        $this->postJson('/api/scim/v2/Users', [
            'userName' => 'New.Person@acme.test',
            'name' => ['givenName' => 'New', 'familyName' => 'Person'],
            'roles' => [['value' => 'admin']],
            'role' => 'admin',
        ])->assertCreated()->assertJsonPath('userName', 'new.person@acme.test')->assertJsonPath('active', true);

        $user = User::where('email', 'new.person@acme.test')->firstOrFail();
        $this->assertSame([User::ROLE_CUSTOMER, $organization->id, 'New Person'], [$user->role, $user->organization_id, $user->name]);
        $this->postJson('/api/scim/v2/Users', ['userName' => 'new.person@acme.test'])->assertConflict();
        $this->getJson('/api/scim/v2/Users')->assertJsonPath('totalResults', 1);
        $this->getJson('/api/scim/v2/Users?filter='.urlencode('userName eq "NEW.person@acme.test"'))->assertJsonPath('totalResults', 1);
        $this->getJson('/api/scim/v2/Users?filter='.urlencode('userName eq "nobody@acme.test"'))->assertJsonPath('totalResults', 0);
        $this->getJson("/api/scim/v2/Users/{$user->id}")->assertOk()->assertJsonMissingPath('password');
    }

    public function test_other_companies_and_admins_cannot_be_touched(): void
    {
        $outsider = $this->member(User::ROLE_CUSTOMER, Organization::createWithSlug('Other'));
        $admin = $this->member(User::ROLE_ADMIN);
        $agent = $this->member(User::ROLE_AGENT);
        $this->withToken($this->scimToken());
        $url = "/api/scim/v2/Users/{$outsider->id}";

        $this->getJson($url)->assertNotFound();
        $this->patchJson($url, $this->deactivation())->assertNotFound();
        $this->deleteJson($url)->assertNotFound();
        $this->getJson('/api/scim/v2/Users?filter='.urlencode("userName eq \"{$outsider->email}\""))->assertJsonPath('totalResults', 0);

        $this->patchJson("/api/scim/v2/Users/{$admin->id}", $this->deactivation())->assertForbidden();
        $this->putJson("/api/scim/v2/Users/{$admin->id}", ['userName' => $admin->email, 'active' => false])->assertForbidden();
        $this->deleteJson("/api/scim/v2/Users/{$admin->id}")->assertForbidden();
        $this->patchJson("/api/scim/v2/Users/{$agent->id}", ['Operations' => [['op' => 'replace', 'value' => ['userName' => 'evil@x.com']]]])->assertStatus(400);

        foreach ([$outsider, $admin, $agent] as $user) {
            $this->assertNull($user->fresh()->deactivated_at);
            $this->assertSame($user->email, $user->fresh()->email);
        }
    }

    public function test_deactivation_revokes_tokens_and_blocks_sign_in(): void
    {
        $agent = $this->member(User::ROLE_AGENT);
        $session = $agent->createToken('auth_token')->plainTextToken;
        $ticket = $this->ticketFor($this->member(User::ROLE_CUSTOMER), ['assignee_id' => $agent->id]);
        $scim = $this->scimToken();

        $this->withToken($scim)->patchJson("/api/scim/v2/Users/{$agent->id}", $this->deactivation())
            ->assertOk()->assertJsonPath('active', false);

        $this->assertSame(0, $agent->tokens()->count());
        $this->assertNull($ticket->fresh()->assignee_id);
        $this->app['auth']->forgetGuards();
        $this->withToken($session)->getJson('/api/user')->assertUnauthorized();
        $this->postJson('/api/login', ['email' => $agent->email, 'password' => 'password'])->assertUnprocessable();

        // A token issued some other way is refused too.
        $late = $agent->createToken('late')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($late)->getJson('/api/user')->assertUnauthorized();

        $this->withToken($scim)->patchJson("/api/scim/v2/Users/{$agent->id}", ['Operations' => [['op' => 'replace', 'value' => ['active' => true]]]])
            ->assertJsonPath('active', true);
        $this->postJson('/api/login', ['email' => $agent->email, 'password' => 'password'])->assertOk();

        $this->withToken($scim)->deleteJson("/api/scim/v2/Users/{$agent->id}")->assertNoContent();
        $this->assertNotNull($agent->fresh()->deactivated_at);
    }
}
