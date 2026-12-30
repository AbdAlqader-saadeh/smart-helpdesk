<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class DataRetentionTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    public function test_it_is_off_by_default_and_admin_only(): void
    {
        $ticket = $this->ticketFor($this->member(User::ROLE_CUSTOMER), ['status' => 'closed']);

        $this->travel(2000)->days();
        $this->artisan('tickets:purge-closed')->assertSuccessful();
        $this->assertModelExists($ticket);

        Sanctum::actingAs($this->member(User::ROLE_AGENT));
        $this->getJson('/api/retention')->assertForbidden();
        $this->putJson('/api/retention', ['closed_ticket_days' => 1])->assertForbidden();
    }

    public function test_old_closed_tickets_and_their_files_are_deleted(): void
    {
        Storage::fake('local');
        $customer = $this->member(User::ROLE_CUSTOMER);
        $old = $this->ticketFor($customer);
        Sanctum::actingAs($customer);
        $this->post("/api/tickets/{$old->id}/attachments", ['file' => UploadedFile::fake()->create('a.txt', 1, 'text/plain')], ['Accept' => 'application/json'])
            ->assertCreated();
        $old->forceFill(['status' => 'closed'])->save();
        $open = $this->ticketFor($customer);
        $foreign = $this->ticketFor($this->member(User::ROLE_CUSTOMER, Organization::createWithSlug('Other')), ['status' => 'closed']);

        Sanctum::actingAs($this->member(User::ROLE_ADMIN));
        $this->putJson('/api/retention', ['closed_ticket_days' => 30])->assertOk();

        $this->travel(29)->days();
        $recent = $this->ticketFor($customer, ['status' => 'closed']);
        $this->artisan('tickets:purge-closed')->assertSuccessful();
        $this->assertModelExists($old);

        $this->travel(2)->days();
        $this->artisan('tickets:purge-closed')->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($open);
        $this->assertModelExists($recent);
        $this->assertModelExists($foreign);
        $this->assertSame([], Storage::disk('local')->allFiles("attachments/{$old->id}"));
        $this->assertTrue(AuditLog::where('action', 'ticket.purged')->where('ticket_id', $old->id)->exists());
    }
}
