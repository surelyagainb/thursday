<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Concern;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SystemHealthController extends Controller
{
    public function __invoke(Request $request)
    {
        $lastChecked = now();
        $storagePath = Storage::disk('local')->path('');
        $totalStorage = disk_total_space($storagePath);
        $freeStorage = disk_free_space($storagePath);
        if ($totalStorage === false || $freeStorage === false || $totalStorage <= 0) {
            throw new \RuntimeException('Unable to read storage capacity for the application filesystem.');
        }

        $usedStorage = max(0, $totalStorage - $freeStorage);
        $storagePercent = min(100, max(0, $usedStorage / $totalStorage * 100));
        $storageStatus = $storagePercent >= 90 ? 'Critical' : ($storagePercent >= 80 ? 'Warning' : 'Healthy');

        $responseStart = hrtime(true);
        try {
            DB::select('SELECT 1');
            $dbStatus = 'Connected';
        } catch (\Throwable) {
            $dbStatus = 'Disconnected';
        }
        $dbMs = round((hrtime(true) - $responseStart) / 1000000, 1);
        if ($dbStatus === 'Connected' && $dbMs > 200) {
            $dbStatus = 'Slow';
        }

        $totalUsers = null;
        $newUsersThisMonth = null;
        $citizenCount = null;
        $sbMemberCount = null;
        $totalConcerns = null;
        $resolvedConcerns = null;
        $kpiMetricsAvailable = false;
        $availableYears = [];
        $selectedYear = null;
        $requestedStatus = $request->query('user_status');
        $selectedUserStatus = is_string($requestedStatus)
            && in_array($requestedStatus, ['active', 'pending', 'declined', 'deactivated'], true)
                ? $requestedStatus
                : null;

        if ($dbStatus !== 'Disconnected') {
            try {
                $driver = DB::connection()->getDriverName();
                $userYearExpression = $driver === 'sqlite'
                    ? "CAST(strftime('%Y', created_at) AS INTEGER)"
                    : 'YEAR(created_at)';
                $concernYearExpression = $driver === 'sqlite'
                    ? "CAST(strftime('%Y', submitted_at) AS INTEGER)"
                    : 'YEAR(submitted_at)';
                $availableYears = User::query()
                    ->selectRaw($userYearExpression.' as year')
                    ->distinct()
                    ->pluck('year')
                    ->merge(Concern::query()
                        ->selectRaw($concernYearExpression.' as year')
                        ->distinct()
                        ->pluck('year'))
                    ->filter()
                    ->map(fn ($year) => (int) $year)
                    ->unique()
                    ->filter(fn ($year) => $year <= 2024)
                    ->merge(range(2020, 2024))
                    ->unique()
                    ->sortDesc()
                    ->values()
                    ->all();

                $requestedYear = filter_var($request->query('year'), FILTER_VALIDATE_INT);
                if ($requestedYear !== false && in_array($requestedYear, $availableYears, true)) {
                    $selectedYear = $requestedYear;
                }

                $userQuery = User::query()
                    ->when($selectedYear !== null, fn ($query) => $query->whereYear('created_at', $selectedYear));
                $this->applyAccountStatus($userQuery, $selectedUserStatus);
                $totalUsers = (clone $userQuery)->count();
                $newUsersThisMonth = (clone $userQuery)->whereBetween('created_at', [
                    $lastChecked->copy()->startOfMonth(),
                    $lastChecked,
                ])->count();
                $citizenCount = (clone $userQuery)->where('role', 'citizen')
                    ->where('is_victoria_masterlist', true)
                    ->count();
                $sbMemberQuery = (clone $userQuery)->where('role', 'sb_member');
                if ($selectedUserStatus === null) {
                    $sbMemberQuery->where('is_active', true)->where('status', 'active');
                }
                $sbMemberCount = $sbMemberQuery->count();
                $concernQuery = Concern::query()
                    ->when($selectedYear !== null, fn ($query) => $query->whereYear('submitted_at', $selectedYear));
                $totalConcerns = (clone $concernQuery)->count();
                $resolvedConcerns = (clone $concernQuery)->whereNotNull('resolved_at')->count();
                $kpiMetricsAvailable = true;
            } catch (QueryException $exception) {
                report($exception);
            }
        }

        $photoUsed = null;
        if ($dbStatus !== 'Disconnected') {
            try {
                $photoUsed = Concern::sum('photo_size');
            } catch (QueryException) {
                $photoUsed = null;
            }
        }

        $logMetrics = $this->readLogMetrics($lastChecked);

        return view('admin.health', [
            'totalStorage' => $totalStorage,
            'usedStorage' => $usedStorage,
            'freeStorage' => $freeStorage,
            'storagePercent' => $storagePercent,
            'storageStatus' => $storageStatus,
            'photoUsed' => $photoUsed,
            'dbStatus' => $dbStatus,
            'dbMs' => $dbMs,
            'lastChecked' => $lastChecked,
            'errors24h' => $logMetrics['errors24h'],
            'errors7d' => $logMetrics['errors7d'],
            'logStatus' => $logMetrics['logStatus'],
            'totalUsers' => $totalUsers,
            'newUsersThisMonth' => $newUsersThisMonth,
            'citizenCount' => $citizenCount,
            'sbMemberCount' => $sbMemberCount,
            'totalConcerns' => $totalConcerns,
            'resolvedConcerns' => $resolvedConcerns,
            'kpiMetricsAvailable' => $kpiMetricsAvailable,
            'availableYears' => $availableYears,
            'selectedYear' => $selectedYear,
            'selectedUserStatus' => $selectedUserStatus,
        ]);
    }

    private function applyAccountStatus($query, ?string $status): void
    {
        match ($status) {
            'active' => $query->where(fn ($where) => $where
                ->where('status', 'active')
                ->orWhere(fn ($legacy) => $legacy->whereNull('status')->where('is_active', true))),
            'pending', 'declined' => $query->where('status', $status),
            'deactivated' => $query->where(fn ($where) => $where
                ->where('status', 'deactivated')
                ->orWhere(fn ($legacy) => $legacy->whereNull('status')->where('is_active', false))),
            default => null,
        };
    }

    private function readLogMetrics(Carbon $checkedAt): array
    {
        $logPaths = glob(storage_path('logs/*.log')) ?: [];
        $readablePaths = array_values(array_filter($logPaths, fn ($path) => is_file($path) && is_readable($path)));
        $errors24h = 0;
        $errors7d = 0;
        $dayAgo = $checkedAt->copy()->subDay();
        $weekAgo = $checkedAt->copy()->subDays(7);
        $failedReads = 0;

        foreach ($readablePaths as $path) {
            try {
                foreach ($this->readLinesFromEnd($path) as $line) {
                    if (! preg_match('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]\s+[^ ]+\.(EMERGENCY|ALERT|CRITICAL|ERROR):/', $line, $matches)) {
                        continue;
                    }

                    try {
                        $loggedAt = Carbon::createFromFormat('Y-m-d H:i:s', $matches[1], config('app.timezone'));
                    } catch (\InvalidArgumentException) {
                        continue;
                    }
                    if ($loggedAt === false) {
                        continue;
                    }
                    if ($loggedAt->lt($weekAgo)) {
                        break;
                    }
                    if ($loggedAt->gt($checkedAt)) {
                        continue;
                    }

                    $errors7d++;
                    if ($loggedAt->gte($dayAgo)) {
                        $errors24h++;
                    }
                }
            } catch (\RuntimeException) {
                $failedReads++;
            }
        }

        if (count($readablePaths) === 0) {
            $logStatus = count($logPaths) > 0 ? 'Unavailable' : 'No log files found';
        } elseif ($failedReads > 0 || count($readablePaths) < count($logPaths)) {
            $logStatus = 'Partial';
        } else {
            $logStatus = 'Available';
        }

        return [
            'errors24h' => $errors24h,
            'errors7d' => $errors7d,
            'logStatus' => $logStatus,
        ];
    }

    private function readLinesFromEnd(string $path): \Generator
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new \RuntimeException('Unable to read an application log file.');
        }

        try {
            $fileStats = fstat($handle);
            if ($fileStats === false) {
                throw new \RuntimeException('Unable to inspect an application log file.');
            }

            $position = $fileStats['size'];
            $buffer = '';
            while ($position > 0) {
                $length = min(8192, $position);
                $position -= $length;
                if (fseek($handle, $position) !== 0) {
                    throw new \RuntimeException('Unable to seek in an application log file.');
                }

                $chunk = fread($handle, $length);
                if ($chunk === false) {
                    throw new \RuntimeException('Unable to read an application log file.');
                }

                $lines = explode("\n", $chunk.$buffer);
                $buffer = array_shift($lines);
                for ($index = count($lines) - 1; $index >= 0; $index--) {
                    yield rtrim($lines[$index], "\r");
                }
            }

            if ($buffer !== '') {
                yield rtrim($buffer, "\r");
            }
        } finally {
            fclose($handle);
        }
    }
}
