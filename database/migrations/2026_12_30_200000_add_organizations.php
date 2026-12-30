<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['users', 'tickets', 'knowledge_articles'];

    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('telegram_chat_id')->nullable();
            $table->timestamps();
        });

        // Everything that already exists belongs to the default organization.
        $defaultId = DB::table('organizations')->insertGetId([
            'name' => 'Default',
            'slug' => 'default',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('organization_id')->nullable()->after('id')
                    ->constrained()->restrictOnDelete();
            });

            DB::table($name)->update(['organization_id' => $defaultId]);

            Schema::table($name, function (Blueprint $table) {
                $table->unsignedBigInteger('organization_id')->nullable(false)->change();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('organization_id');
            });
        }

        Schema::dropIfExists('organizations');
    }
};
