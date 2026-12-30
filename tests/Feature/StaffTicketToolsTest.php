<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\Tag;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class StaffTicketToolsTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    public function test_category_must_be_a_fixed_key_and_search_finds_it_by_label(): void
    {
        Queue::fake();
        Sanctum::actingAs($this->member(User::ROLE_CUSTOMER));

        $this->postJson('/api/tickets', ['title' => 'Hello', 'description' => 'x', 'category' => 'عام'])
            ->assertJsonValidationErrors('category');
        $this->postJson('/api/tickets', ['title' => 'Hello', 'description' => 'x', 'category' => 'billing'])
            ->assertCreated();

        $this->getJson('/api/tickets?search='.urlencode('الفواتير'))->assertJsonCount(1, 'data');
    }

    public function test_migration_maps_obvious_old_categories_only(): void
    {
        $owner = $this->member(User::ROLE_CUSTOMER);
        $arabic = $this->ticketFor($owner, ['category' => 'عام']);
        $english = $this->ticketFor($owner, ['category' => 'Payments']);
        $unknown = $this->ticketFor($owner, ['category' => 'ops']);

        (require database_path('migrations/2026_12_30_400000_normalize_ticket_categories.php'))->up();

        $this->assertSame('general', $arabic->refresh()->category);
        $this->assertSame('billing', $english->refresh()->category);
        $this->assertSame('ops', $unknown->refresh()->category);
    }

    public function test_staff_tag_tickets_and_filter_by_tag(): void
    {
        $customer = $this->member(User::ROLE_CUSTOMER);
        $ticket = $this->ticketFor($customer);
        $this->ticketFor($customer);
        Sanctum::actingAs($this->member(User::ROLE_AGENT));

        $id = $this->postJson("/api/tickets/{$ticket->id}/tags", ['name' => '  vip  '])
            ->assertOk()->assertJsonPath('data.0.name', 'vip')->json('data.0.id');
        $this->getJson("/api/tickets?tag={$id}")->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $ticket->id);
        $this->deleteJson("/api/tickets/{$ticket->id}/tags/{$id}")->assertNoContent();
        $this->assertSame(0, Tag::count());
    }

    public function test_tags_are_hidden_from_customers_and_other_organizations(): void
    {
        $customer = $this->member(User::ROLE_CUSTOMER);
        $ticket = $this->ticketFor($customer);

        Sanctum::actingAs($customer);
        $this->getJson("/api/tickets/{$ticket->id}/tags")->assertForbidden();
        $this->getJson('/api/tags')->assertForbidden();
        $this->getJson('/api/tickets?tag=1')->assertJsonValidationErrors('tag');

        Sanctum::actingAs($this->member(User::ROLE_ADMIN, Organization::createWithSlug('Other')));
        $this->postJson("/api/tickets/{$ticket->id}/tags", ['name' => 'x'])->assertNotFound();
    }

    public function test_canned_responses_are_scoped_to_the_organization_and_staff(): void
    {
        Sanctum::actingAs($this->member(User::ROLE_AGENT));
        $id = $this->postJson('/api/canned-responses', ['title' => 'Hi', 'body' => 'Hello there'])
            ->assertCreated()->json('data.id');
        $this->getJson('/api/canned-responses')->assertJsonCount(1, 'data');

        Sanctum::actingAs($this->member(User::ROLE_ADMIN, Organization::createWithSlug('Other')));
        $this->getJson('/api/canned-responses')->assertJsonCount(0, 'data');
        $this->deleteJson("/api/canned-responses/{$id}")->assertNotFound();

        Sanctum::actingAs($this->member(User::ROLE_CUSTOMER));
        $this->getJson('/api/canned-responses')->assertForbidden();
        $this->postJson('/api/canned-responses', ['title' => 'x', 'body' => 'y'])->assertForbidden();
    }

    public function test_merge_moves_replies_and_files_then_closes_the_source(): void
    {
        Storage::fake('local');
        Queue::fake();
        $customer = $this->member(User::ROLE_CUSTOMER);
        $source = $this->ticketFor($customer);
        $target = $this->ticketFor($customer);

        Sanctum::actingAs($customer);
        $this->postJson("/api/tickets/{$source->id}/replies", ['body' => 'More detail'])->assertCreated();
        $this->post("/api/tickets/{$source->id}/attachments", ['file' => UploadedFile::fake()->create('log.txt', 1, 'text/plain')], ['Accept' => 'application/json'])->assertCreated();

        Sanctum::actingAs($this->member(User::ROLE_AGENT));
        $this->postJson("/api/tickets/{$source->id}/merge", ['target_id' => $target->id])
            ->assertOk()->assertJsonPath('data.id', $target->id);

        $source->refresh();
        $this->assertSame(['closed', $target->id], [$source->status, (int) $source->merged_into_id]);
        $this->assertSame($target->id, (int) TicketReply::sole()->ticket_id);
        $path = DB::table('ticket_attachments')->where('ticket_id', $target->id)->value('path');
        $this->assertStringStartsWith("attachments/{$target->id}/", $path);
        Storage::disk('local')->assertExists($path);
        $this->assertSame(2, AuditLog::where('action', 'ticket.merged')->count());

        $this->postJson("/api/tickets/{$source->id}/replies", ['body' => 'late'])->assertUnprocessable();
        $this->postJson("/api/tickets/{$target->id}/merge", ['target_id' => $source->id])->assertUnprocessable();
    }

    public function test_merge_is_refused_across_customers_and_for_customers(): void
    {
        $customer = $this->member(User::ROLE_CUSTOMER);
        $source = $this->ticketFor($customer);
        $own = $this->ticketFor($customer);
        $foreign = $this->ticketFor($this->member(User::ROLE_CUSTOMER));

        Sanctum::actingAs($customer);
        $this->postJson("/api/tickets/{$source->id}/merge", ['target_id' => $own->id])->assertForbidden();

        Sanctum::actingAs($this->member(User::ROLE_ADMIN));
        foreach ([$foreign->id, $source->id] as $target) {
            $this->postJson("/api/tickets/{$source->id}/merge", ['target_id' => $target])->assertJsonValidationErrors('target_id');
        }
        $this->getJson("/api/tickets/{$source->id}/merge-candidates")->assertJsonCount(1, 'data');
        $this->assertNull(Ticket::find($source->id)->merged_into_id);
    }

    public function test_staff_see_who_else_is_viewing_and_customers_never_do(): void
    {
        $customer = $this->member(User::ROLE_CUSTOMER);
        $ticket = $this->ticketFor($customer);
        $first = $this->member(User::ROLE_AGENT);
        $url = "/api/tickets/{$ticket->id}/viewing";

        Sanctum::actingAs($first);
        $this->postJson($url)->assertExactJson(['data' => []]);

        Sanctum::actingAs($this->member(User::ROLE_AGENT));
        $this->postJson($url)->assertExactJson(['data' => [$first->name]]);

        Sanctum::actingAs($customer);
        $this->postJson($url)->assertForbidden();

        $this->travel(1)->minutes();
        Sanctum::actingAs($first);
        $this->postJson($url)->assertExactJson(['data' => []]);
    }
}
