<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Concern;
use App\Models\IssueFlag;
use App\Services\RecurringIssues;
use App\Services\ReviewAttention;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/** SB member home page: community overview with stats, map, chart and a table per barangay. */
class DashboardController extends Controller
{
    /** Marker-map data for the SB dashboard. It is separate from the dashboard HTML. */
    public function mapData(Request $request, RecurringIssues $recurring): JsonResponse
    {
        $barangay = trim((string) $request->query('barangay', ''));
        $category = trim((string) $request->query('category', ''));
        $recurringByKey = $recurring->find(6, $barangay ?: null, $category ?: null)
            ->keyBy(fn ($issue) => $issue['barangay'].'|'.$issue['category']);

        $reports = Concern::whereNull('canonical_concern_id')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->when($barangay !== '', fn ($query) => $query->where('barangay', $barangay))
            ->when($category !== '', fn ($query) => $query->whereJsonContains('categories', $category))
            ->latest('submitted_at')
            ->get(['id', 'reference', 'barangay', 'description', 'categories', 'latitude', 'longitude', 'reports_count', 'submitted_at'])
            ->map(function ($concern) use ($recurringByKey) {
                $matchedCategory = null;
                $matchedIssue = null;

                foreach ($concern->categoryKeys() as $candidateCategory) {
                    $issue = $recurringByKey->get($concern->barangay.'|'.$candidateCategory);
                    if ($issue !== null) {
                        $matchedCategory = $candidateCategory;
                        $matchedIssue = $issue;
                        break;
                    }
                }

                $reportsCount = (int) $concern->reports_count;
                $isRecurring = $matchedIssue !== null;

                return [
                    'id' => $concern->id,
                    'reference' => $concern->reference,
                    'barangay' => $concern->barangay,
                    'title' => 'Concern '.$concern->reference,
                    'detail' => \Illuminate\Support\Str::limit($concern->description, 140),
                    'latitude' => (float) $concern->latitude,
                    'longitude' => (float) $concern->longitude,
                    'reports_count' => $reportsCount,
                    'submitted_at' => $concern->submitted_at->toIso8601String(),
                    'url' => route('staff.concerns.show', $concern),
                    'is_recurring' => $isRecurring,
                    'recurring_span' => $isRecurring ? (int) $matchedIssue['span'] : 0,
                    'recurring_total' => $isRecurring ? (int) $matchedIssue['times'] : $reportsCount,
                    'recurring_url' => $isRecurring
                        ? route('staff.recurring', [
                            'barangay' => $concern->barangay,
                            'category' => $matchedCategory,
                            'issue' => $matchedIssue['key'],
                        ])
                        : null,
                    'heat_intensity' => min(1.0, (0.25 * $reportsCount) + ($isRecurring ? 0.4 : 0)),
                ];
            })->values();

        return response()->json([
            'reports' => $reports,
            'cleanups' => [],
        ]);
    }

    /** Show the overview for the chosen barangay, category and period (3 or 6 months). */
    public function index(Request $request, RecurringIssues $recurring, ReviewAttention $reviewAttention)
    {
        $preset = $request->query('period', 'month');
        $from = match ($preset) {
            'today' => now()->startOfDay(),
            'week' => now()->startOfWeek(),
            'year' => now()->startOfYear(),
            'all' => now()->subYears(20),
            default => now()->startOfMonth(),
        };
        $months = match ($preset) {
            'today', 'week' => 1,
            'year' => 12,
            'all' => 24,
            default => 1,
        };
        $barangay = $request->query('barangay');
        $category = $request->query('category');
        $labels   = RecurringIssues::monthLabels($months);

        $concerns = Concern::filter(['barangay' => $barangay, 'category' => $category])
            ->whereNull('canonical_concern_id')
            ->where('submitted_at', '>=', $from)
            ->where('submitted_at', '<=', now())
            ->get(['id','reference','barangay','description','categories','submitted_at','matched_at','reviewed_at','decision','reports_count','rejection_reason']);
        $recentConcerns = $concerns->sortByDesc('submitted_at')->take(10)->values();

        // One row per barangay: total, matched, unmatched
        $rows = collect(config('concerns.barangays'))
            ->when($barangay && \in_array($barangay, config('concerns.barangays'), true), fn ($c) => $c->filter(fn ($b) => $b === $barangay))
            ->map(function ($name) use ($concerns) {
                $mine = $concerns->where('barangay', $name);
                $matched = $mine->filter(fn ($c) => $c->isMatched())->count();

                return ['name' => $name, 'total' => $mine->count(), 'matched' => $matched, 'unmatched' => $mine->count() - $matched];
            })
            ->sort(fn ($a, $b) => [$b['total'], $a['name']] <=> [$a['total'], $b['name']])
            ->values();

        $total   = $rows->sum('total');
        $matched = $rows->sum('matched');

        // Chart: concerns per month, stacked by category (a concern with several categories counts in each)
        $chart = [];
        foreach (config('concerns.categories') as $key => $cat) {
            if ($category && $key !== $category) continue;

            $perMonth = array_fill_keys(array_keys($labels), 0);
            foreach ($concerns as $c) {
                if (! \in_array($key, $c->categoryKeys(), true)) continue;

                $month = $c->submitted_at->format('Y-m');
                if (isset($perMonth[$month])) $perMonth[$month]++;
            }
            $chart[] = ['key' => $key, 'label' => $cat['label'], 'data' => array_values($perMonth)];
        }

        // Map pins (only barangays that have coordinates in config/staff.php)
        $pins = [];
        foreach (config('staff.pins') as $name => $p) {
            $pins[] = ['name' => $name, 'lat' => $p['lat'], 'lng' => $p['lng'], 'primary' => $p['primary'] ?? false,
                       'total' => $rows->firstWhere('name', $name)['total'] ?? 0];
        }

        $reviewAttention->syncReminders($request->user());

        return view('staff.dashboard', [
            'months'    => $months,
            'period'    => $preset,
            'barangay'  => $barangay,
            'category'  => $category,
            'rows'      => $rows,
            'recentConcerns' => $recentConcerns,
            'total'     => $total,
            'matched'   => $matched,
            'pending'   => $total - $matched,
            'recurring' => $recurring->find($months, $barangay, $category)->count(),
            'flagged'   => IssueFlag::where('type', IssueFlag::REVIEW)->whereNotNull('ordinance_id')->distinct('ordinance_id')->count('ordinance_id'),
            'chart'     => $chart,
            'labels'    => array_values($labels),
            'pins'      => $pins,
        ]);
    }
}
