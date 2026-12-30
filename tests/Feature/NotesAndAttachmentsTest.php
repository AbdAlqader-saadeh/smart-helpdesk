<?php

namespace Tests\Feature;

use App\Models\TicketAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class NotesAndAttachmentsTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        Storage::fake('local');
    }

    public function test_internal_notes_are_invisible_to_customers(): void
    {
        $customer = $this->member(User::ROLE_CUSTOMER);
        $ticket = $this->ticketFor($customer);
        $url = "/api/tickets/{$ticket->id}/replies";

        Sanctum::actingAs($this->member(User::ROLE_AGENT));
        $this->postJson($url, ['body' => 'private note', 'is_internal' => true])
            ->assertCreated()->assertJsonPath('data.is_internal', true);
        $this->assertNull($ticket->fresh()->first_responded_at, 'A note is not a response to the customer.');
        $this->getJson($url)->assertJsonCount(1, 'data');

        Sanctum::actingAs($customer);
        $this->getJson($url)->assertOk()->assertJsonCount(0, 'data')->assertDontSee('private note');
        $this->postJson($url, ['body' => 'sneaky', 'is_internal' => true])->assertUnprocessable();
    }

    public function test_attachments_respect_visibility_and_ownership(): void
    {
        $customer = $this->member(User::ROLE_CUSTOMER);
        $ticket = $this->ticketFor($customer);
        $url = "/api/tickets/{$ticket->id}/attachments";

        Sanctum::actingAs($customer);
        $publicId = $this->postJson($url, ['file' => UploadedFile::fake()->create('screen.png', 100, 'image/png')])
            ->assertCreated()->assertJsonMissingPath('data.path')->json('data.id');

        Sanctum::actingAs($this->member(User::ROLE_AGENT));
        $internalId = $this->postJson($url, ['file' => UploadedFile::fake()->create('server.log', 5, 'text/plain'), 'is_internal' => true])
            ->assertCreated()->json('data.id');
        $this->getJson($url)->assertJsonCount(2, 'data');

        Sanctum::actingAs($customer);
        $this->getJson($url)->assertJsonCount(1, 'data');
        $this->get("{$url}/{$publicId}")->assertOk()->assertDownload('screen.png');
        $this->get("{$url}/{$internalId}")->assertNotFound();
        $this->deleteJson("{$url}/{$publicId}")->assertForbidden();

        Sanctum::actingAs($this->member(User::ROLE_CUSTOMER));
        $this->getJson($url)->assertForbidden();
        $this->get("{$url}/{$publicId}")->assertForbidden();
    }

    public function test_dangerous_or_oversized_files_are_rejected_and_delete_removes_the_file(): void
    {
        $ticket = $this->ticketFor($this->member(User::ROLE_CUSTOMER));
        $url = "/api/tickets/{$ticket->id}/attachments";
        Sanctum::actingAs($this->member(User::ROLE_ADMIN));

        foreach ([
            UploadedFile::fake()->create('shell.php', 1, 'application/x-php'),
            UploadedFile::fake()->create('page.html', 1, 'text/html'),
            UploadedFile::fake()->create('big.pdf', 3000, 'application/pdf'),
        ] as $file) {
            $this->postJson($url, ['file' => $file])->assertUnprocessable();
        }

        $id = $this->postJson($url, ['file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])
            ->assertCreated()->json('data.id');
        $path = TicketAttachment::findOrFail($id)->path;
        Storage::disk('local')->assertExists($path);

        $this->deleteJson("/api/tickets/{$ticket->id}")->assertNoContent();
        Storage::disk('local')->assertMissing($path);
    }
}
