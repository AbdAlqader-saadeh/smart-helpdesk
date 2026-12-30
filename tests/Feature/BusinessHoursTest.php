<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class BusinessHoursTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    private function schedule(array $overrides = []): array
    {
        return $overrides + [
            'timezone' => 'Asia/Amman', // UTC+3
            'days' => array_map(fn (int $day): array => ['day' => $day, 'open' => '09:00', 'close' => '17:00'], [0, 1, 2, 3, 4]),
            'holidays' => ['2027-01-03'],
        ];
    }

    public function test_without_configuration_sla_runs_around_the_clock(): void
    {
        $this->travelTo('2027-01-01 12:00:00'); // a Friday

        $ticket = $this->ticketFor($this->member(User::ROLE_CUSTOMER), ['priority' => 'high']);

        $this->assertSame('2027-01-01 16:00:00', $ticket->first_response_due_at->format('Y-m-d H:i:s'));
    }

    public function test_deadlines_skip_closed_hours_weekends_and_holidays(): void
    {
        Sanctum::actingAs($this->member(User::ROLE_ADMIN));
        $this->putJson('/api/business-hours', $this->schedule())->assertOk();

        // Thursday 16:00 in Amman: one hour left, then Fri, Sat and the Sunday holiday are closed.
        $this->travelTo('2026-12-31 13:00:00');
        $ticket = $this->ticketFor($this->member(User::ROLE_CUSTOMER), ['priority' => 'high']);

        // 4h response: 1h on Thursday + 3h on Monday from 09:00 Amman (06:00 UTC).
        $this->assertSame('2027-01-04 09:00:00', $ticket->first_response_due_at->format('Y-m-d H:i:s'));

        // Another organization is not affected.
        $other = $this->ticketFor($this->member(User::ROLE_CUSTOMER, Organization::createWithSlug('Other')), ['priority' => 'high']);
        $this->assertSame('2026-12-31 17:00:00', $other->first_response_due_at->format('Y-m-d H:i:s'));
    }

    public function test_admin_only_validation_and_reset(): void
    {
        Sanctum::actingAs($this->member(User::ROLE_AGENT));
        $this->getJson('/api/business-hours')->assertForbidden();
        $this->putJson('/api/business-hours', $this->schedule())->assertForbidden();
        $this->deleteJson('/api/business-hours')->assertForbidden();

        Sanctum::actingAs($this->member(User::ROLE_ADMIN));
        $this->putJson('/api/business-hours', $this->schedule(['days' => [['day' => 1, 'open' => '17:00', 'close' => '09:00']]]))
            ->assertUnprocessable()->assertJsonValidationErrors('days.0.close');
        $this->putJson('/api/business-hours', $this->schedule())->assertOk();
        $this->deleteJson('/api/business-hours')->assertNoContent();
        $this->getJson('/api/business-hours')->assertOk()->assertJsonPath('data', null);
    }
}
