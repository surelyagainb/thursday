<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Concern;
use App\Models\IssueFlag;
use App\Services\RecurringIssues;
use Illuminate\Http\Request;

class ReportsController extends Controller
{
    public function index(Request $request, RecurringIssues $recurring)
    {
        $period = $request->query('period', 'month');
        if (! in_array($period, ['today', 'week', 'month', 'year', 'all'], true)) {
            $period = 'month';
        }

        $from = match ($period) {
            'today' => now()->startOfDay(),
            'week' => now()->startOfWeek(),
            'year' => now()->startOfYear(),
            'all' => now()->subYears(20),
            default => now()->startOfMonth(),
        };

        $categoryLabels = config('concerns.categories', []);
        $flagsByIssue = IssueFlag::all()->groupBy(fn (IssueFlag $flag) => $flag->barangay.'|'.$flag->category);
        $recurringByIssue = $recurring->find(6)->keyBy(fn (array $issue) => $issue['key']);

        $rows = Concern::query()
            ->whereNull('canonical_concern_id')
            ->where('submitted_at', '>=', $from)
            ->with([
                'matchedOrdinance',
                'matches' => fn ($query) => $query->with('ordinance')->orderByDesc('score'),
            ])
            ->orderByDesc('submitted_at')
            ->get()
            ->map(function (Concern $concern) use ($categoryLabels, $flagsByIssue, $recurringByIssue) {
                $issueKeys = collect($concern->categoryKeys())
                    ->map(fn (string $category) => $concern->barangay.'|'.$category);
                $flags = $issueKeys->flatMap(fn (string $key) => $flagsByIssue->get($key, collect()));
                $recurringIssue = $issueKeys
                    ->map(fn (string $key) => $recurringByIssue->get($key))
                    ->filter()
                    ->first();

                $isNewOrdinanceFlag = $flags->contains(fn (IssueFlag $flag) => $flag->type === IssueFlag::NEW_ORDINANCE);
                $isReviewFlag = $flags->contains(fn (IssueFlag $flag) => $flag->type === IssueFlag::REVIEW);
                $flagType = $recurringIssue
                    ? 'RECURRING'
                    : ($isNewOrdinanceFlag ? 'NEW ORDINANCE' : ($isReviewFlag ? 'REVIEW' : 'NONE'));

                $decision = match (true) {
                    $concern->decision === 'rejected' => ['label' => 'REJECTED', 'class' => 'red'],
                    $concern->decision === 'unmatched' => ['label' => 'UNMATCHED', 'class' => 'gray'],
                    $concern->decision === 'confirmed' || $concern->reviewed_at !== null => ['label' => 'APPROVED', 'class' => 'green'],
                    default => ['label' => 'PENDING', 'class' => 'amber'],
                };

                $topMatch = $concern->matches->first();
                $bestOrdinance = $concern->matchedOrdinance ?: $topMatch?->ordinance;
                $maxScore = max(1, (int) config('matching.category_points', 0) + (int) config('matching.keyword_cap', 0));
                $score = $topMatch
                    ? max(0, min(1, (float) $topMatch->score / $maxScore))
                    : null;
                $reasons = collect($topMatch?->reasons ?? [])
                    ->map(fn ($reason) => is_scalar($reason) ? trim((string) $reason) : '')
                    ->filter()
                    ->implode(', ');
                $submittedAt = $concern->submitted_at;

                return [
                    'reference' => $concern->reference,
                    'submitted_at' => $submittedAt?->format('Y-m-d') ?? '—',
                    'submitted_time' => $submittedAt?->format('H:i') ?? '—',
                    'barangay' => $concern->barangay,
                    'location' => $concern->location ?: '—',
                    'categories' => collect($concern->categoryKeys())
                        ->map(fn (string $category) => $categoryLabels[$category]['label'] ?? ucfirst($category))
                        ->implode(', '),
                    'reports_count' => (int) ($concern->reports_count ?? 1),
                    'decision' => $decision,
                    'flag_type' => $flagType,
                    'matched_ordinance' => $bestOrdinance?->number ?: 'None',
                    'ordinance_id' => $bestOrdinance?->getKey(),
                    'match_score' => $score === null ? '—' : number_format($score, 2),
                    'match_score_sort' => $score,
                    'confidence' => $topMatch?->confidence ? strtoupper($topMatch->confidence) : '—',
                    'match_reasons' => $reasons !== '' ? $reasons : '—',
                    'suggest_new' => $concern->suggest_new || $isNewOrdinanceFlag ? 'YES' : 'NO',
                ];
            });

        return view('staff.reports', [
            'rows' => $rows,
            'period' => $period,
        ]);
    }
}
