<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // No row means the organization works 24/7.
        Schema::create('business_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('timezone', 64);
            $table->json('days');     // [{day: 0-6 (Sunday = 0), open: "09:00", close: "17:00"}]
            $table->json('holidays'); // ["2027-01-01"]
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_schedules');
    }
};
