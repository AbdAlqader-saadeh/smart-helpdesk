<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('channels', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10); // email | telegram | whatsapp | widget
            $table->string('token_hash', 64)->unique();
            $table->text('credentials')->nullable(); // encrypted
            $table->timestamps();
            $table->unique(['organization_id', 'type']);
        });

        Schema::create('channel_contacts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('channel_id')->constrained()->cascadeOnDelete();
            $table->string('external_id'); // email address, chat ID or phone number
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['channel_id', 'external_id']);
        });

        // Providers deliver the same message again after a timeout.
        Schema::create('channel_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('channel_id')->constrained()->cascadeOnDelete();
            $table->string('external_id', 64);
            $table->timestamps();
            $table->unique(['channel_id', 'external_id']);
        });

        Schema::table('tickets', function (Blueprint $table): void {
            $table->foreignId('channel_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('channel_id');
        });
        Schema::dropIfExists('channel_messages');
        Schema::dropIfExists('channel_contacts');
        Schema::dropIfExists('channels');
    }
};
