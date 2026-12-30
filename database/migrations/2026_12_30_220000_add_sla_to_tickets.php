<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = [
        'first_response_due_at', 'first_responded_at', 'response_breached_at',
        'resolution_due_at', 'resolved_at', 'resolution_breached_at',
    ];

    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            foreach (self::COLUMNS as $column) {
                $table->dateTime($column)->nullable();
            }
            $table->index(['first_response_due_at', 'first_responded_at']);
            $table->index(['resolution_due_at', 'resolved_at']);
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['first_response_due_at', 'first_responded_at']);
            $table->dropIndex(['resolution_due_at', 'resolved_at']);
            $table->dropColumn(self::COLUMNS);
        });
    }
};
