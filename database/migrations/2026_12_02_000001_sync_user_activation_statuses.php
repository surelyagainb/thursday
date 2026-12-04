<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('status', 'active')
            ->update([
                'is_active' => true,
                'is_activated' => true,
                'email_verified_at' => DB::raw('COALESCE(email_verified_at, CURRENT_TIMESTAMP)'),
            ]);

        DB::table('users')
            ->where('status', 'pending')
            ->where(function ($query) {
                $query->where('is_activated', true)->orWhereNotNull('email_verified_at');
            })
            ->update([
                'is_active' => true,
                'is_activated' => true,
                'email_verified_at' => DB::raw('COALESCE(email_verified_at, CURRENT_TIMESTAMP)'),
                'status' => 'active',
            ]);

        DB::table('users')
            ->whereIn('status', ['deactivated', 'declined'])
            ->update([
                'is_active' => false,
                'status' => 'inactive',
            ]);

        DB::table('users')
            ->where('status', 'inactive')
            ->update(['is_active' => false]);

        DB::table('users')
            ->where('status', 'pending')
            ->update(['is_active' => false]);
    }

    public function down(): void
    {
    }
};
