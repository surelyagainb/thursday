<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ordinances', function (Blueprint $table) {
            $table->text('title')->change();
        });
    }

    public function down(): void
    {
        if (DB::table('ordinances')->whereRaw('length(title) > 255')->exists()) {
            throw new \RuntimeException('Cannot shrink ordinance titles while any title exceeds 255 characters.');
        }

        Schema::table('ordinances', function (Blueprint $table) {
            $table->string('title')->change();
        });
    }
};
