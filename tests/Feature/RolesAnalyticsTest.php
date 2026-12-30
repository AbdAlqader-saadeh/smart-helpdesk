<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class RolesAnalyticsTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    public function test_a_custom_role_grants_only_what_it_lists_inside_its_company(): void
    {
        Queue::fake();
        $admin = $this->member(User::ROLE_ADMIN);
        $agent = $this->member(User::ROLE_AGENT);
        $this->ticketFor($this->member(User::ROLE_CUSTOMER));
        $this->ticketFor($this->member(User::ROLE_CUSTOMER, Organization::createWithSlug('Other')));

        Sanctum::actingAs($agent);
        $this->getJson('/api/analytics')->assertForbidden();
        $this->getJson('/api/knowledge-articles')->assertForbidden();
        $this->postJson('/api/custom-roles', ['name' => 'X', 'permissions' => ['analytics.view']])->assertForbidden();

        Sanctum::actingAs($admin);
        $this->postJson('/api/custom-roles', ['name' => 'Bad', 'permissions' => ['users.manage']])->assertUnprocessable();
        $role = $this->postJson('/api/custom-roles', ['name' => 'Lead', 'permissions' => ['analytics.view']])->assertCreated()->json('data.id');
        $this->putJson("/api/users/{$agent->id}/custom-role", ['custom_role_id' => $role])->assertOk();
        $customer = $this->member(User::ROLE_CUSTOMER);
        $this->putJson("/api/users/{$customer->id}/custom-role", ['custom_role_id' => $role])->assertUnprocessable();

        Sanctum::actingAs($agent->fresh());
        $this->getJson('/api/analytics')->assertOk()->assertJsonPath('data.total', 1);
        $this->getJson('/api/knowledge-articles')->assertForbidden();
        $this->getJson('/api/user')->assertOk()->assertSee('analytics.view');
    }
}
