<?php
// app/Http/Controllers/Admin/ReportController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Concern;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    /** Show the summary page */
    public function summary()
    {
        $concerns = Concern::with(['matchedOrdinance', 'categories'])
            ->orderByDesc('submitted_at')
            ->get();

        return view('admin.summary', compact('concerns'));
    }

    /** Export CSV with all 13 columns */
    public function exportCsv()
    {
        $filename = 'legislative-concern-summary_' . now()->format('Ymd_His') . '.csv';

        $handle = fopen('php://output', 'w');
        // Header row (all 13 columns)
        $header = [
            'Reference',
            'Submitted At',
            'Barangay',
            'Categories',
            'Decision',
            'Flag Type',
            'Matched Ordinance',
            'Location',
            'Reports Count',
            'Match Score',
            'Confidence',
            'Match Reasons',
            'Suggest New',
        ];
        fputcsv($handle, $header);

        Concern::with(['matchedOrdinance', 'categories'])
            ->orderByDesc('submitted_at')
            ->chunk(200, function ($rows) use ($handle) {
                foreach ($rows as $c) {
                    // Format date so Excel treats it as text.
                    $submitted = "\t" . $c->submitted_at->format('Y-m-d H:i');

                    $line = [
                        $c->reference,
                        $submitted,
                        $c->barangay,
                        implode('|', $c->categories ?? []),
                        $c->decision,
                        $c->flag_type,
                        optional($c->matchedOrdinance)->number,
                        $c->location,
                        $c->reports_count,
                        $c->match_score,
                        $c->confidence,
                        implode('|', $c->match_reasons ?? []),
                        $c->suggest_new ? 'Yes' : 'No',
                    ];
                    fputcsv($handle, $line);
                }
            });

        // Return CSV response (no storage needed)
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];
        return response()->stream(function () use ($handle) {
            fclose($handle);
        }, 200, $headers);
    }
}