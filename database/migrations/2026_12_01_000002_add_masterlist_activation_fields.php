<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('id_number', 60)->nullable()->unique()->after('employee_id');
            $table->date('birthdate')->nullable()->after('id_number');
            $table->boolean('is_activated')->default(false)->after('is_active');
        });

        DB::table('users')
            ->where('is_active', true)
            ->whereNotNull('verified_at')
            ->update([
                'is_activated' => true,
                'email_verified_at' => DB::raw('COALESCE(email_verified_at, verified_at)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['id_number']);
            $table->dropColumn(['id_number', 'birthdate', 'is_activated']);
        });
    }
};
