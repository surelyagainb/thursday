<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('committees', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->string('name', 190)->unique();
            $table->text('focus')->nullable();
            $table->timestamps();
        });

        foreach (config('admin.committees', []) as $key => $committee) {
            DB::table('committees')->insert([
                'key' => $key,
                'name' => $committee['name'],
                'focus' => $committee['focus'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('committees');
    }
};
