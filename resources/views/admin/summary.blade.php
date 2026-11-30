{{-- resources/views/admin/summary.blade.php --}}
@extends('layouts.admin')

@section('title', 'Legislative & Concern Summary Report')
@section('crumb', 'Legislative & Concern Summary')

@push('head')
<link rel="stylesheet" href="{{ asset('css/admin-summary.css') }}">
@endpush

@section('content')
<div class="summary-wrapper">
    {{-- Toolbar (hidden on print) --}}
    <div class="toolbar">
        <a href="{{ route('admin.summary.exportCsv') }}" class="btn primary">Export CSV</a>
        <button class="btn" onclick="window.print()">Print / PDF</button>
    </div>

    <table class="summary-table">
        <thead>
        <tr>
            <th>Reference</th>
            <th>Submitted At</th>
            <th>Barangay</th>
            <th>Categories</th>
            <th>Decision</th>
            <th>Flag Type</th>
            <th>Matched Ordinance</th>

            {{-- the 6 hidden‑on‑screen columns – print‑only --}}
            <th class="print-only">Location</th>
            <th class="print-only">Reports Count</th>
            <th class="print-only">Match Score</th>
            <th class="print-only">Confidence</th>
            <th class="print-only">Match Reasons</th>
            <th class="print-only">Suggest New</th>
        </tr>
        </thead>

        <tbody>
        @foreach($concerns as $c)
            <tr>
                <td>{{ $c->reference }}</td>
                <td class="date-cell">{{ $c->submitted_at->format('Y-m-d H:i') }}</td>
                <td>{{ $c->barangay }}</td>

                <td class="pill-list">
                    @foreach($c->categories as $cat)
                        <span class="pill">{{ $cat }}</span>
                    @endforeach
                </td>

                <td class="badge {{ $c->decisionClass() }}">{{ $c->decision }}</td>
                <td class="badge {{ $c->flagClass() }}">{{ $c->flag_type }}</td>
                <td>
                    @if($c->matchedOrdinance)
                        <a href="{{ route('staff.ordinances.show', $c->matchedOrdinance) }}"
                           class="badge matched">{{ $c->matchedOrdinance->number }}</a>
                    @else
                        —
                    @endif
                </td>

                {{-- Print‑only columns --}}
                <td class="print-only">{{ $c->location }}</td>
                <td class="print-only">{{ $c->reports_count }}</td>
                <td class="print-only">{{ $c->match_score }}</td>
                <td class="print-only">{{ $c->confidence }}</td>
                <td class="print-only">{{ implode(', ', $c->match_reasons ?? []) }}</td>
                <td class="print-only">{{ $c->suggest_new ? 'Yes' : 'No' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection