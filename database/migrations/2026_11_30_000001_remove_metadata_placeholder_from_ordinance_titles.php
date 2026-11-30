<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([' (Metadata Pending)', ' (Metadata Missing)'] as $suffix) {
            $ordinances = DB::table('ordinances')
                ->where('title', 'like', '%'.$suffix)
                ->get(['id', 'title']);

            foreach ($ordinances as $ordinance) {
                DB::table('ordinances')
                    ->where('id', $ordinance->id)
                    ->update(['title' => substr($ordinance->title, 0, -strlen($suffix))]);
            }
        }
    }

    public function down(): void
    {
        throw new LogicException('Removed ordinance metadata placeholders cannot be safely restored.');
    }
};
