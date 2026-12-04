<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Violation;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ViolationController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $barangay = trim((string) $request->query('barangay', ''));
        $status = trim((string) $request->query('status', ''));
        if (! in_array($status, Violation::STATUSES, true)) $status = '';

        $violations = Violation::query()
            ->with(['user', 'concern'])
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($where) => $where
                    ->where('reference', 'like', $like)
                    ->orWhere('description', 'like', $like));
            })
            ->when(in_array($barangay, config('concerns.barangays'), true), fn ($query) => $query->where('barangay', $barangay))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest('occurred_at')
            ->paginate(15)
            ->withQueryString();

        $userIds = $violations->getCollection()
            ->where('category', 'user_violation')
            ->pluck('user_id')
            ->filter()
            ->unique()
            ->values();
        $strikeNumbers = [];
        if ($userIds->isNotEmpty()) {
            $counts = [];
            Violation::query()
                ->where('category', 'user_violation')
                ->whereIn('user_id', $userIds)
                ->orderBy('id')
                ->get(['id', 'user_id'])
                ->each(function (Violation $record) use (&$counts, &$strikeNumbers) {
                    $counts[$record->user_id] = ($counts[$record->user_id] ?? 0) + 1;
                    $strikeNumbers[$record->id] = $counts[$record->user_id];
                });
        }
        $violations->getCollection()->each(function (Violation $violation) use ($strikeNumbers) {
            if ($violation->category === 'user_violation') {
                $violation->setAttribute('strike_number', $strikeNumbers[$violation->id] ?? null);
            }
        });

        return view('admin.violations.index', [
            'violations' => $violations,
            'filters' => compact('q', 'barangay', 'status'),
            'categories' => config('concerns.categories'),
            'barangays' => config('concerns.barangays'),
            'statuses' => Violation::STATUSES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $userId = $request->user()->id;
        $violation = DB::transaction(function () use ($data, $userId) {
            $violation = Violation::create($data + [
                'reference' => null,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);
            $violation->reference = 'VIC-VIO-'.$violation->occurred_at->format('Y').'-'.str_pad((string) $violation->id, 6, '0', STR_PAD_LEFT);
            $violation->save();

            return $violation;
        });

        AuditLogger::activity('Violation record created', $violation->reference);

        return redirect()->route('admin.violations.index', ['q' => $violation->reference])
            ->with('status', 'Violation record created.');
    }

    public function update(Request $request, Violation $violation)
    {
        $data = $this->validated($request);
        $violation->update($data + ['updated_by' => $request->user()->id]);
        AuditLogger::activity('Violation record updated', $violation->reference);

        return back()->with('status', 'Violation record updated.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'barangay' => ['required', 'string', Rule::in(config('concerns.barangays'))],
            'category' => ['required', 'string', Rule::in(array_merge(array_keys(config('concerns.categories')), ['user_violation']))],
            'description' => ['required', 'string', 'max:5000'],
            'occurred_at' => ['required', 'date'],
            'status' => ['required', 'string', Rule::in(Violation::STATUSES)],
        ]);
    }
}
