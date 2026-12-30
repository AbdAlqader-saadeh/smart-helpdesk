<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('tickets', 'embedding_model')) {
            Schema::table('tickets', function (Blueprint $table) {
                $table->string('embedding_model')->nullable()->after('embedding');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('tickets', 'embedding_model')) {
            Schema::table('tickets', function (Blueprint $table) {
                $table->dropColumn('embedding_model');
            });
        }
    }
};
