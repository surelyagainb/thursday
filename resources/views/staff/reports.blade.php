@extends('layouts.staff')
@section('title', 'Legislative & Concern Summary Report')
@section('crumb', 'Reports')
@push('head')
  <style>
    .reports-table{min-width:1450px}
    .reports-table td{white-space:normal}
    .reports-table .report-reference,
    .reports-table .report-date,
    .reports-table .report-count,
    .reports-table .report-decision,
    .reports-table .report-flag,
    .reports-table .report-score,
    .reports-table .report-confidence,
    .reports-table .report-suggest{white-space:nowrap}
    .reports-table .report-reasons{min-width:220px;max-width:340px;overflow-wrap:anywhere}
    .report-ordinance-link{font-weight:600;white-space:nowrap}
    @media print{
      @page{size:landscape;margin:8mm}
      .skip-link,.role-topbar,.role-utility-bar,.system-footer,
      .reports-page-head .row,.reports-date-filter{display:none!important}
      .role-main{width:100%!important;max-width:none!important;margin:0!important;padding:0!important}
      .reports-page-head{display:block!important;margin:0 0 8px!important;padding:0!important}
      .reports-page-head h1{font-size:18pt!important}
      .reports-page-head p{margin:4px 0!important;font-size:9pt!important}
      .reports-table-card{overflow:visible!important;border:0!important;box-shadow:none!important}
      .reports-table-wrap{width:100%!important;overflow:visible!important}
      #reportsTable{display:table!important;width:100%!important;min-width:0!important;table-layout:fixed;font-size:7pt}
      #reportsTable thead{display:table-header-group}
      #reportsTable th,
      #reportsTable td{position:static!important;padding:3pt!important;font-size:7pt!important;white-space:normal!important;overflow-wrap:anywhere}
      #reportsTable tr{break-inside:avoid}
      #reportsTable .report-reference,
      #reportsTable .report-count,
      #reportsTable .report-decision,
      #reportsTable .report-flag,
      #reportsTable .report-score,
      #reportsTable .report-confidence,
      #reportsTable .report-suggest{white-space:normal!important}
      #reportsTable a{color:#000!important;text-decoration:none!important}
      #reportsTable .badge{border:1px solid #999;background:#fff!important;color:#000!important}
    }
  </style>
@endpush
@section('content')
  <div class="page-head reports-page-head">
    <div>
      <h1>Legislative &amp; Concern Summary Report</h1>
      <p>Verified concerns, recurring issue flags, ordinance matches, and legislative recommendations mapped to the database schema.</p>
    </div>
    <div class="row gap">
      <button type="button" class="btn" onclick="window.print()">Print</button>
      <button type="button" class="btn primary" id="exportCsv">Export CSV</button>
    </div>
  </div>
  <form class="filters card reports-date-filter" method="GET">
    <div>
      <label for="rp">Date range</label>
      <select id="rp" name="period">
        <option value="today" @selected($period === 'today')>Today</option>
        <option value="week" @selected($period === 'week')>This week</option>
        <option value="month" @selected($period === 'month')>This month</option>
        <option value="year" @selected($period === 'year')>This year</option>
        <option value="all" @selected($period === 'all')>All time</option>
      </select>
    </div>
    <div class="btns"><button type="submit" class="btn primary">Apply</button></div>
  </form>
  <section class="card flush reports-table-card">
    <div class="table-wrap reports-table-wrap">
      <table class="table reports-table" data-sortable id="reportsTable">
        <caption>Legislative and concern summary report</caption>
        <thead>
          <tr>
            <th scope="col">REFERENCE</th>
            <th scope="col">SUBMITTED AT</th>
            <th scope="col">BARANGAY</th>
            <th scope="col">LOCATION</th>
            <th scope="col">CATEGORIES</th>
            <th scope="col" data-sort-type="number">REPORTS COUNT</th>
            <th scope="col">DECISION</th>
            <th scope="col">FLAG TYPE</th>
            <th scope="col">MATCHED ORDINANCE</th>
            <th scope="col" data-sort-type="number">MATCH SCORE</th>
            <th scope="col">CONFIDENCE</th>
            <th scope="col">MATCH REASONS</th>
            <th scope="col">SUGGEST NEW</th>
          </tr>
        </thead>
        <tbody>
          @forelse($rows as $row)
            @php
              $flagClass = match($row['flag_type']) {
                'RECURRING', 'NEW ORDINANCE' => 'amber',
                'REVIEW' => 'blue',
                default => 'gray',
              };
              $confidenceClass = match($row['confidence']) {
                'HIGH' => 'blue',
                'MEDIUM' => 'amber',
                'LOW' => 'gray',
                default => 'gray',
              };
            @endphp
            <tr>
              <td class="report-reference"><b>{{ $row['reference'] }}</b></td>
              <td class="report-date" data-sort="{{ $row['submitted_at'] }} {{ $row['submitted_time'] }}">
                <time>{{ $row['submitted_at'] }}<br>{{ $row['submitted_time'] }}</time>
              </td>
              <td>{{ $row['barangay'] }}</td>
              <td>{{ $row['location'] }}</td>
              <td>{{ $row['categories'] }}</td>
              <td class="report-count" data-sort="{{ $row['reports_count'] }}">{{ $row['reports_count'] }}</td>
              <td class="report-decision"><span class="badge {{ $row['decision']['class'] }}">{{ $row['decision']['label'] }}</span></td>
              <td class="report-flag">
                @if($row['flag_type'] === 'NONE')
                  <span class="badge gray">—</span>
                @else
                  <span class="badge {{ $flagClass }}">{{ $row['flag_type'] }}</span>
                @endif
              </td>
              <td>
                @if($row['ordinance_id'])
                  <a class="report-ordinance-link" href="{{ route('staff.ordinances.show', $row['ordinance_id']) }}">{{ $row['matched_ordinance'] }}</a>
                @else
                  {{ $row['matched_ordinance'] }}
                @endif
              </td>
              <td class="report-score" data-sort="{{ $row['match_score_sort'] ?? '' }}">{{ $row['match_score'] }}</td>
              <td class="report-confidence"><span class="badge {{ $confidenceClass }}">{{ $row['confidence'] }}</span></td>
              <td class="report-reasons">{{ $row['match_reasons'] }}</td>
              <td class="report-suggest">{{ $row['suggest_new'] }}</td>
            </tr>
          @empty
            <tr class="report-empty"><td colspan="13" class="empty">No concerns found for this date range.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
@endsection
@push('scripts')
  <script>
    document.getElementById("exportCsv").addEventListener("click", () => {
      const table = document.getElementById("reportsTable");
      const cleanCell = value => value.replace(/[\r\n]+/g, " ").replace(/[▲▼]/g, "").trim();
      const csvRow = cells => [...cells].map(cell => '"' + cleanCell(cell.innerText).replace(/"/g, '""') + '"').join(",");
      const headers = [...table.tHead.rows[0].cells];
      const rows = [...table.tBodies[0].rows].filter(row => !row.classList.contains("report-empty"));
      const lines = [csvRow(headers), ...rows.map(row => csvRow(row.cells))];
      const blob = new Blob(["\uFEFF" + lines.join("\r\n")], { type: "text/csv;charset=utf-8" });
      const link = document.createElement("a");
      link.href = URL.createObjectURL(blob);
      link.download = "legislative-concern-summary-report.csv";
      link.click();
      setTimeout(() => URL.revokeObjectURL(link.href), 0);
      window.UI?.announce("Legislative and concern summary CSV exported.");
    });
  </script>
@endpush
