<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $validKeys = array_fill_keys(DB::table('committees')->pluck('key')->all(), true);
        $assignedKeys = [];
        $assignments = [];
        $membershipsByUser = [];

        foreach (DB::table('users')
            ->where('role', 'sb_member')
            ->whereNotNull('committees')
            ->orderBy('id')
            ->get(['id', 'committees']) as $user) {
            $storedKeys = json_decode((string) $user->committees, true);
            $memberKeys = [];

            foreach (is_array($storedKeys) ? $storedKeys : [] as $key) {
                if (! is_string($key) || ! isset($validKeys[$key]) || isset($assignedKeys[$key])) {
                    continue;
                }

                $assignedKeys[$key] = true;
                $memberKeys[] = $key;
                $assignments[] = [
                    'committee_key' => $key,
                    'user_id' => $user->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            $membershipsByUser[$user->id] = $memberKeys;
        }

        $legacyKeys = [];
        foreach (DB::table('users')->where('role', 'sb_member')->whereNotNull('committees')->pluck('committees') as $stored) {
            $keys = json_decode((string) $stored, true);
            foreach (is_array($keys) ? array_unique($keys) : [] as $key) {
                if (is_string($key) && isset($validKeys[$key])) {
                    $legacyKeys[$key] = ($legacyKeys[$key] ?? 0) + 1;
                }
            }
        }
        $duplicateKeys = array_keys(array_filter($legacyKeys, fn ($count) => $count > 1));
        if ($duplicateKeys !== []) {
            throw new RuntimeException(
                'Resolve duplicate SB committee assignments before migrating: '.implode(', ', $duplicateKeys)
            );
        }

        Schema::create('committee_assignments', function (Blueprint $table) {
            $table->string('committee_key', 64)->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreign('committee_key')->references('key')->on('committees')->cascadeOnDelete();
            $table->timestamps();
        });

        foreach ($membershipsByUser as $userId => $memberKeys) {
            DB::table('users')
                ->where('id', $userId)
                ->update(['committees' => $memberKeys === [] ? null : json_encode($memberKeys)]);
        }

        if ($assignments !== []) {
            DB::table('committee_assignments')->insert($assignments);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('committee_assignments');
    }
};
