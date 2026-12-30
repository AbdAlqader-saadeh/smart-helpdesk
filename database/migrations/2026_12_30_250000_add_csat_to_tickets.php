<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            $table->unsignedTinyInteger('csat_rating')->nullable();
            $table->string('csat_comment', 1000)->nullable();
            $table->timestamp('csat_submitted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table): void {
            $table->dropColumn(['csat_rating', 'csat_comment', 'csat_submitted_at']);
        });
    }
};
