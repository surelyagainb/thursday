<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('violation_count')->default(0);
            $table->timestamp('submission_suspended_until')->nullable();
        });

        Schema::table('violations', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->foreignId('concern_id')->nullable()->after('user_id')->constrained('concerns')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->after('concern_id')->constrained('users')->nullOnDelete();
            $table->string('reason', 40)->nullable()->after('category');
            $table->text('remarks')->nullable()->after('reason');
            $table->string('action_taken', 32)->nullable()->after('remarks');
            $table->timestamp('cleared_at')->nullable()->after('action_taken');
        });
    }

    public function down(): void
    {
        Schema::table('violations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('concern_id');
            $table->dropConstrainedForeignId('recorded_by');
            $table->dropColumn(['reason', 'remarks', 'action_taken', 'cleared_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['violation_count', 'submission_suspended_until']);
        });
    }
};
