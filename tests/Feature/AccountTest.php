<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        Notification::fake();
    }

    public function test_an_admin_invites_and_the_invitee_joins_that_company_once(): void
    {
        $company = Organization::createWithSlug('Nour');
        Sanctum::actingAs($this->member(User::ROLE_ADMIN, $company));
        $url = $this->postJson('/api/invitations', ['email' => 'New@Nour.test', 'role' => 'agent'])
            ->assertCreated()->json('url');
        $token = basename($url);
        $this->assertNotSame($token, Invitation::first()->token_hash);

        $payload = ['token' => $token, 'name' => 'Sami', 'password' => 'password-123', 'password_confirmation' => 'password-123'];
        $this->postJson('/api/invitations/accept', ['token' => 'wrong'] + $payload)->assertUnprocessable();
        $this->postJson('/api/invitations/accept', $payload)->assertCreated();
        $this->postJson('/api/invitations/accept', $payload)->assertUnprocessable();

        $this->assertDatabaseHas('users', ['email' => 'new@nour.test', 'role' => 'agent', 'organization_id' => $company->id]);
    }

    public function test_expired_invitations_and_non_admins_are_refused(): void
    {
        Sanctum::actingAs($this->member(User::ROLE_ADMIN));
        $token = basename($this->postJson('/api/invitations', ['email' => 'late@x.test', 'role' => 'agent'])->json('url'));

        $this->travel(Invitation::DAYS_VALID + 1)->days();
        $this->postJson('/api/invitations/accept', [
            'token' => $token, 'name' => 'Late', 'password' => 'password-123', 'password_confirmation' => 'password-123',
        ])->assertUnprocessable();

        Sanctum::actingAs($this->member(User::ROLE_AGENT));
        $this->postJson('/api/invitations', ['email' => 'a@x.test', 'role' => 'admin'])->assertForbidden();
        $this->getJson('/api/users')->assertForbidden();
    }

    public function test_role_changes_stay_inside_the_company_and_release_staff_work(): void
    {
        $admin = $this->member(User::ROLE_ADMIN);
        $agent = $this->member(User::ROLE_AGENT);
        $outsider = $this->member(User::ROLE_AGENT, Organization::createWithSlug('Other'));
        $ticket = $this->ticketFor($this->member(User::ROLE_CUSTOMER), ['assignee_id' => $agent->id]);

        Sanctum::actingAs($admin);
        $this->patchJson("/api/users/{$outsider->id}", ['role' => 'admin'])->assertNotFound();
        $this->patchJson("/api/users/{$admin->id}", ['role' => 'customer'])->assertForbidden();
        $this->patchJson("/api/users/{$agent->id}", ['role' => 'customer'])->assertOk();

        $this->assertNull($ticket->fresh()->assignee_id);
    }

    public function test_password_reset_does_not_reveal_accounts_and_signs_out_devices(): void
    {
        $user = $this->member(User::ROLE_CUSTOMER);
        $user->createToken('old');

        $known = $this->postJson('/api/forgot-password', ['email' => $user->email])->assertOk()->json();
        $this->postJson('/api/forgot-password', ['email' => 'nobody@x.test'])->assertOk()->assertExactJson($known);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $mail) use (&$token) {
            $token = $mail->token;

            return true;
        });

        $payload = ['email' => $user->email, 'token' => $token, 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'];
        $this->postJson('/api/reset-password', $payload)->assertOk();
        $this->assertSame(0, $user->tokens()->count());
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'new-password-1'])->assertOk();
    }
}
