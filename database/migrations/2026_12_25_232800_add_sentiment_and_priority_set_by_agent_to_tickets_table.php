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
        Schema::table('tickets', function (Blueprint $table) {
            if (! Schema::hasColumn('tickets', 'sentiment')) {
                $table->string('sentiment')->nullable()->after('category');
            }
            if (! Schema::hasColumn('tickets', 'priority_set_by_agent')) {
                $table->boolean('priority_set_by_agent')->default(false)->after('priority');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            if (Schema::hasColumn('tickets', 'sentiment')) {
                $table->dropColumn('sentiment');
            }
            if (Schema::hasColumn('tickets', 'priority_set_by_agent')) {
                $table->dropColumn('priority_set_by_agent');
            }
        });
    }
};
