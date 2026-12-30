<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_fields', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('label', 60);
            $table->string('type', 10); // text | number | select | checkbox
            $table->json('options')->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_staff_only')->default(false);
            $table->timestamps();
            $table->unique(['organization_id', 'label']);
        });

        Schema::create('ticket_field_values', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_field_id')->constrained()->cascadeOnDelete();
            $table->text('value');
            $table->timestamps();
            $table->unique(['ticket_id', 'ticket_field_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_field_values');
        Schema::dropIfExists('ticket_fields');
    }
};
