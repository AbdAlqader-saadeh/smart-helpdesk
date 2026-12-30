<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\TicketField;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMembers;
use Tests\TestCase;

class TicketFieldTest extends TestCase
{
    use CreatesMembers, RefreshDatabase;

    private function field(array $attributes, ?Organization $organization = null): TicketField
    {
        $field = new TicketField($attributes + ['type' => 'text']);
        $field->forceFill(['organization_id' => ($organization ?? Organization::default())->id])->save();

        return $field;
    }

    public function test_only_admins_define_fields_of_their_own_company(): void
    {
        $foreign = $this->field(['label' => 'Foreign'], Organization::createWithSlug('Other'));

        Sanctum::actingAs($this->member(User::ROLE_AGENT));
        $this->postJson('/api/ticket-fields', ['label' => 'A', 'type' => 'text'])->assertForbidden();

        Sanctum::actingAs($this->member(User::ROLE_ADMIN));
        $this->postJson('/api/ticket-fields', ['label' => 'Plan', 'type' => 'select'])->assertJsonValidationErrors('options');
        $this->postJson('/api/ticket-fields', ['label' => 'Plan', 'type' => 'select', 'options' => ['Free', 'Pro']])->assertCreated();
        $this->getJson('/api/ticket-fields')->assertJsonCount(1, 'data');
        $this->putJson("/api/ticket-fields/{$foreign->id}", ['label' => 'Mine'])->assertNotFound();
        $this->deleteJson("/api/ticket-fields/{$foreign->id}")->assertNotFound();
    }

    public function test_values_are_validated_when_a_ticket_is_created(): void
    {
        Queue::fake();
        $plan = $this->field(['label' => 'Plan', 'type' => 'select', 'options' => ['Free', 'Pro'], 'is_required' => true]);
        $count = $this->field(['label' => 'Count', 'type' => 'number']);
        $internal = $this->field(['label' => 'Cost centre', 'is_staff_only' => true, 'is_required' => true]);
        $foreign = $this->field(['label' => 'Foreign'], Organization::createWithSlug('Other'));
        Sanctum::actingAs($this->member(User::ROLE_CUSTOMER));
        $ticket = ['title' => 'Printer', 'description' => 'Broken'];

        $this->getJson('/api/ticket-fields')->assertJsonCount(2, 'data')->assertDontSee('Cost centre');
        $this->postJson('/api/tickets', $ticket)->assertJsonValidationErrors("custom_fields.{$plan->id}");
        $this->postJson('/api/tickets', $ticket + ['custom_fields' => [$plan->id => 'Gold', $count->id => 'many']])
            ->assertJsonValidationErrors(["custom_fields.{$plan->id}", "custom_fields.{$count->id}"]);

        foreach ([$internal, $foreign] as $hidden) {
            $this->postJson('/api/tickets', $ticket + ['custom_fields' => [$plan->id => 'Pro', $hidden->id => 'x']])
                ->assertJsonValidationErrors('custom_fields');
        }

        $id = $this->postJson('/api/tickets', $ticket + ['custom_fields' => [$plan->id => 'Pro', $count->id => 3]])
            ->assertCreated()->json('data.id');
        $this->assertDatabaseHas('ticket_field_values', ['ticket_id' => $id, 'ticket_field_id' => $plan->id, 'value' => 'Pro']);
        $this->assertDatabaseCount('ticket_field_values', 2);
    }

    public function test_customers_never_see_or_set_staff_only_values(): void
    {
        $shown = $this->field(['label' => 'Device']);
        $internal = $this->field(['label' => 'Cost centre', 'is_staff_only' => true]);
        $customer = $this->member(User::ROLE_CUSTOMER);
        $ticket = $this->ticketFor($customer);
        $url = "/api/tickets/{$ticket->id}/fields";

        Sanctum::actingAs($this->member(User::ROLE_AGENT));
        $this->putJson($url, ['custom_fields' => [$shown->id => 'Laptop', $internal->id => 'CC-SECRET']])->assertOk()->assertSee('CC-SECRET');

        Sanctum::actingAs($customer);
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.value', 'Laptop')->assertDontSee('CC-SECRET');
        $this->getJson("/api/tickets/{$ticket->id}")->assertDontSee('CC-SECRET');
        $this->putJson($url, ['custom_fields' => [$internal->id => 'mine']])->assertJsonValidationErrors('custom_fields');
        $this->assertDatabaseHas('ticket_field_values', ['value' => 'CC-SECRET']);

        Sanctum::actingAs($this->member(User::ROLE_CUSTOMER));
        $this->getJson($url)->assertForbidden();
        $this->putJson($url, ['custom_fields' => [$shown->id => 'x']])->assertForbidden();

        Sanctum::actingAs($this->member(User::ROLE_ADMIN, Organization::createWithSlug('Other')));
        $this->getJson($url)->assertNotFound();
    }
}
