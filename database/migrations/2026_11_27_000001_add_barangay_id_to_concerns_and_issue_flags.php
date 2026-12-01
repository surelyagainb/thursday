<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Connects the barangays table to the rest of the database.
     * The old "barangay" name column stays (the pages still use it); barangay_id is the real link.
     */
    public function up(): void
    {
        Schema::table('concerns', function (Blueprint $table) {
            $table->foreignId('barangay_id')->nullable()->after('user_id')
                ->constrained('barangays')->nullOnDelete();
        });

        Schema::table('issue_flags', function (Blueprint $table) {
            $table->foreignId('barangay_id')->nullable()->after('barangay')
                ->constrained('barangays')->nullOnDelete();
        });

        // Fill in the link for rows that already exist (match by the saved barangay name)
        foreach (DB::table('barangays')->get(['id', 'name']) as $barangay) {
            DB::table('concerns')->where('barangay', $barangay->name)->update(['barangay_id' => $barangay->id]);
            DB::table('issue_flags')->where('barangay', $barangay->name)->update(['barangay_id' => $barangay->id]);
        }
    }

    public function down(): void
    {
        Schema::table('issue_flags', function (Blueprint $table) {
            $table->dropConstrainedForeignId('barangay_id');
        });

        Schema::table('concerns', function (Blueprint $table) {
            $table->dropConstrainedForeignId('barangay_id');
        });
    }
};
