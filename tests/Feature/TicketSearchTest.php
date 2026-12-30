<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class TicketSearchTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_search_and_filters_run_on_the_server(): void
    {
        $agent = $this->member(User::ROLE_AGENT);
        $customer = $this->member(User::ROLE_CUSTOMER);
        $printer = $this->ticketFor($customer, ['title' => 'Printer jam', 'assignee_id' => $agent->id]);
        $this->ticketFor($customer, ['title' => 'Refund 100% please', 'status' => 'closed', 'priority' => 'high']);
        $this->ticketFor($customer, ['title' => 'مشكلة بالدفع']);

        Sanctum::actingAs($agent);
        foreach ([
            'search=printer' => 1,
            'search=%23'.$printer->id => 1,
            'search=100%25' => 1,
            'search=%25' => 1,
            'search=_' => 0,
            'search='.urlencode('الدفع') => 1,
            'status=closed' => 1,
            'priority=high&status=open' => 0,
            'assignee=me' => 1,
            'assignee=none' => 2,
        ] as $query => $expected) {
            $this->getJson("/api/tickets?{$query}")->assertOk()->assertJsonCount($expected, 'data');
        }

        $this->getJson('/api/tickets?status=nope')->assertUnprocessable();
    }

    public function test_search_never_leaves_the_users_scope(): void
    {
        $other = Organization::createWithSlug('Other');
        $mine = $this->member(User::ROLE_CUSTOMER);
        $this->ticketFor($mine, ['title' => 'shared words']);
        $this->ticketFor($this->member(User::ROLE_CUSTOMER), ['title' => 'shared words']);
        $this->ticketFor($this->member(User::ROLE_CUSTOMER, $other), ['title' => 'shared words']);

        Sanctum::actingAs($mine);
        $this->getJson('/api/tickets?search=shared')->assertJsonCount(1, 'data');
        $this->getJson('/api/tickets?assignee=none')->assertUnprocessable();
        $this->getJson('/api/tickets/stats')->assertOk()->assertJsonPath('data.total', 1);

        Sanctum::actingAs($this->member(User::ROLE_ADMIN));
        $this->getJson('/api/tickets?search=shared')->assertJsonCount(2, 'data');
        $this->getJson('/api/tickets/stats')
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.status.open', 2)
            ->assertJsonPath('data.priority.medium', 2);
    }
}
