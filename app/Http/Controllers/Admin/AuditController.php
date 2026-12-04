<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

/** Admin page for the audit trail and history, plus the PDF report. */
class AuditController extends Controller
{
    private const DAYS = 30;

    /** Which tab is open: "history" or "audit" (default). */
    private function tab(Request $request): string
    {
        return $request->query('tab') === 'history' ? 'history' : 'audit';
    }

    /** The log rows for a tab, newest first, limited to the last 30 days. */
    private function query(string $tab)
    {
        return AuditLog::where('type', $tab)
            ->where('created_at', '>=', now()->subDays(self::DAYS))
            ->latest()->latest('id');
    }

    /** Show 10 log rows per page. */
    public function index(Request $request)
    {
        $tab = $this->tab($request);
        $q = trim((string) $request->query('q'));
        $user = trim((string) $request->query('user'));
        $logs = $this->query($tab)
            ->when($q !== '', fn ($query) => $query->where(function ($where) use ($q) {
                $like = '%'.$q.'%';
                $where->where('event','like',$like)->orWhere('detail','like',$like)->orWhere('actor_name','like',$like);
            }))
            ->when($user !== '', fn ($query) => $query->where('actor_name','like','%'.$user.'%'))
            ->paginate(10)->withQueryString();

        return view('admin.audit', [
            'tab' => $tab,
            'logs' => $logs,
            'days' => self::DAYS,
            'filters' => ['q'=>$q,'user'=>$user],
        ]);
    }

    /** View the matching log as a PDF report. */
    public function export(Request $request)
    {
        $tab = $this->tab($request);

        AuditLogger::activity('Audit log PDF viewed', ucfirst($tab === 'audit' ? 'audit trail' : 'history'));

        $q = trim((string) $request->query('q'));
        $user = trim((string) $request->query('user'));
        $rows = $this->query($tab)
            ->when($q !== '', fn ($query) => $query->where(function ($where) use ($q) {
                $like='%'.$q.'%';
                $where->where('event','like',$like)->orWhere('detail','like',$like)->orWhere('actor_name','like',$like);
            }))
            ->when($user !== '', fn ($query) => $query->where('actor_name','like','%'.$user.'%'))
            ->get();

        $filename = ($tab === 'audit' ? 'audit-trail' : 'history').'-'.now()->format('Y-m-d').'.pdf';

        return response($this->buildPdf($rows, $tab, $q, $user), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function buildPdf($rows, string $tab, string $search, string $user): string
    {
        $title = $tab === 'audit' ? 'Audit trail' : 'Workspace history';
        $metadata = [
            'Generated: '.now()->format('Y-m-d H:i:s'),
            'Period: Last '.self::DAYS.' days',
        ];
        if ($search !== '') $metadata[] = 'Search: '.substr($search, 0, 120).(strlen($search) > 120 ? '...' : '');
        if ($user !== '') $metadata[] = 'User filter: '.substr($user, 0, 120).(strlen($user) > 120 ? '...' : '');

        $columns = [
            ['label' => 'Event', 'width' => 136],
            ['label' => 'User', 'width' => 108],
            ['label' => 'Target', 'width' => 236],
            ['label' => 'Time', 'width' => 136],
            ['label' => 'IP address', 'width' => 104],
        ];
        $tableX = 36;
        $tableWidth = array_sum(array_column($columns, 'width'));
        $headerTop = 520 - (count($metadata) - 2) * 12;
        $bodyTop = $headerTop - 22;
        $bottomMargin = 36;
        $lineHeight = 10;
        $maxLinesPerSegment = max(1, (int) floor(($bodyTop - $bottomMargin - 8) / $lineHeight));
        $tableRows = [];
        foreach ($rows as $row) {
            $values = [
                (string) $row->event,
                (string) $row->actor_name,
                (string) ($row->detail ?: '-'),
                $row->created_at->format('Y-m-d H:i:s'),
                (string) ($row->ip_address ?: '-'),
            ];
            $wrappedCells = [];
            foreach ($columns as $index => $column) {
                $maxCharacters = max(8, (int) floor(($column['width'] - 10) / 4.2));
                $wrappedCells[] = $this->wrapPdfCell($values[$index], $maxCharacters);
            }

            $segmentCount = max(1, (int) ceil(max(array_map('count', $wrappedCells)) / $maxLinesPerSegment));
            for ($segment = 0; $segment < $segmentCount; $segment++) {
                $cells = [];
                foreach ($wrappedCells as $wrappedCell) {
                    $cells[] = array_slice($wrappedCell, $segment * $maxLinesPerSegment, $maxLinesPerSegment);
                }
                $lineCount = max(1, max(array_map('count', $cells)));
                $tableRows[] = [
                    'cells' => $cells,
                    'height' => $lineCount * $lineHeight + 8,
                ];
            }
        }

        if (empty($tableRows)) {
            $tableRows[] = [
                'cells' => [['No events found for the selected filters.'], [], [], [], []],
                'height' => 26,
            ];
        }

        $pages = [[]];
        $pageIndex = 0;
        $cursorY = $bodyTop;
        foreach ($tableRows as $tableRow) {
            if ($cursorY - $tableRow['height'] < $bottomMargin && ! empty($pages[$pageIndex])) {
                $pages[] = [];
                $pageIndex++;
                $cursorY = $bodyTop;
            }
            $pages[$pageIndex][] = $tableRow;
            $cursorY -= $tableRow['height'];
        }

        $objects = [
            "<< /Type /Catalog /Pages 2 0 R >>",
            "<< /Type /Pages /Kids [".implode(' ', array_map(
                fn ($index) => (5 + $index * 2).' 0 R',
                array_keys($pages)
            ))."] /Count ".count($pages)." >>",
            "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>",
            "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>",
        ];

        foreach ($pages as $index => $pageLines) {
            $pageObject = 5 + $index * 2;
            $streamObject = $pageObject + 1;
            $content = "BT\n/F2 18 Tf\n1 0 0 1 36 574 Tm\n(".$this->escapePdfText($title).") Tj\nET\n";
            $content .= "BT\n/F1 8 Tf\n1 0 0 1 700 578 Tm\n(".$this->escapePdfText('Page '.($index + 1).' of '.count($pages)).") Tj\nET\n";
            $metadataY = 550;
            foreach ($metadata as $line) {
                $safeLine = preg_replace('/[^\x20-\x7E]/', '', $line) ?: '';
                $content .= "BT\n/F1 8 Tf\n1 0 0 1 36 {$metadataY} Tm\n(".$this->escapePdfText($safeLine).") Tj\nET\n";
                $metadataY -= 12;
            }

            $content .= "0.91 0.94 0.97 rg\n{$tableX} ".($headerTop - 22)." {$tableWidth} 22 re f\n";
            $content .= "0.78 G\n0.5 w\n{$tableX} ".($headerTop - 22)." {$tableWidth} 22 re S\n";
            $columnX = $tableX;
            foreach ($columns as $column) {
                $content .= "BT\n/F2 8.5 Tf\n1 0 0 1 ".($columnX + 5).' '.($headerTop - 14)." Tm\n(".$this->escapePdfText($column['label']).") Tj\nET\n";
                $columnX += $column['width'];
                if ($columnX < $tableX + $tableWidth) {
                    $content .= "{$columnX} ".($headerTop - 22)." m {$columnX} {$headerTop} l S\n";
                }
            }

            $rowTop = $bodyTop;
            foreach ($pageLines as $rowIndex => $tableRow) {
                $rowBottom = $rowTop - $tableRow['height'];
                if ($rowIndex % 2 === 1) {
                    $content .= "0.97 0.98 0.99 rg\n{$tableX} {$rowBottom} {$tableWidth} {$tableRow['height']} re f\n";
                }
                $content .= "0.82 G\n0.5 w\n{$tableX} {$rowBottom} {$tableWidth} {$tableRow['height']} re S\n";

                $columnX = $tableX;
                foreach ($columns as $columnIndex => $column) {
                    if ($columnIndex > 0) {
                        $content .= "{$columnX} {$rowBottom} m {$columnX} {$rowTop} l S\n";
                    }
                    $textY = $rowTop - 13;
                    foreach ($tableRow['cells'][$columnIndex] as $cellLine) {
                        $content .= "BT\n/F1 8.5 Tf\n1 0 0 1 ".($columnX + 5)." {$textY} Tm\n(".$this->escapePdfText($cellLine).") Tj\nET\n";
                        $textY -= $lineHeight;
                    }
                    $columnX += $column['width'];
                }
                $rowTop = $rowBottom;
            }

            $objects[] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 792 612] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$streamObject} 0 R >>";
            $objects[] = "<< /Length ".strlen($content)." >>\nstream\n".$content."\nendstream";
        }

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        for ($index = 1; $index <= count($objects); $index++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$index]);
        }
        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\n";
        $pdf .= "startxref\n".$xref."\n%%EOF";

        return $pdf;
    }

    private function wrapPdfCell(string $text, int $characters): array
    {
        $text = preg_replace('/\s+/', ' ', trim($text)) ?: '';
        $text = preg_replace('/[^\x20-\x7E]/', '', $text) ?: '';

        return $text === '' ? ['-'] : explode("\n", wordwrap($text, $characters, "\n", true));
    }

    private function escapePdfText(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}
