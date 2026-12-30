<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            $table->boolean('auto_reply_enabled')->default(false);
            $table->boolean('quality_scoring_enabled')->default(false);
        });

        Schema::table('tickets', function (Blueprint $table): void {
            // Set once and never cleared: one automatic answer per ticket.
            $table->timestamp('auto_replied_at')->nullable();
            $table->string('auto_reply_outcome', 10)->nullable(); // solved | human
        });

        // An automatic answer has no human author.
        Schema::table('ticket_replies', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->boolean('is_automated')->default(false);
        });

        // Kept apart from tickets so a score is never serialized with one by accident.
        Schema::create('ticket_quality_scores', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('clarity');
            $table->unsignedTinyInteger('tone');
            $table->unsignedTinyInteger('resolution');
            $table->string('note', 500);
            $table->unsignedBigInteger('last_reply_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_quality_scores');
        Schema::table('ticket_replies', function (Blueprint $table): void {
            $table->dropColumn('is_automated');
        });
        Schema::table('tickets', function (Blueprint $table): void {
            $table->dropColumn(['auto_replied_at', 'auto_reply_outcome']);
        });
        Schema::table('organizations', function (Blueprint $table): void {
            $table->dropColumn(['auto_reply_enabled', 'quality_scoring_enabled']);
        });
    }
};
