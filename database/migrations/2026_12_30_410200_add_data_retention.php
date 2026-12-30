<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retention_policies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('closed_ticket_days')->nullable(); // null = keep forever
            $table->timestamps();
        });

        Schema::table('tickets', function (Blueprint $table): void {
            $table->dateTime('closed_at')->nullable();
            $table->index(['organization_id', 'status', 'closed_at']);
        });

        DB::table('tickets')->where('status', 'closed')->update(['closed_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            // MySQL lets the composite index serve the organization foreign key; give it
            // another one before dropping it.
            $table->index('organization_id');
            $table->dropIndex(['organization_id', 'status', 'closed_at']);
            $table->dropColumn('closed_at');
        });
        Schema::dropIfExists('retention_policies');
    }
};
