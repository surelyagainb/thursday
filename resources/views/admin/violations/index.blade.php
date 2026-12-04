@extends('layouts.admin')
@section('title', 'Violations Archive')
@section('heading', 'Violations Archive')
@section('lead', 'Record and manage violation cases for municipal follow-up.')

@section('heading-actions')
  <button class="btn primary violation-create-button" type="button" data-open="createViolation">+ Record violation</button>
@endsection

@push('head')
<style>
  .page-heading-row{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:18px}
  .page-heading-copy{min-width:0}
  .page-heading-copy h1{margin-bottom:4px}
  .page-heading-copy .lead{margin:0}
  .violation-create-button{flex:none;min-height:42px}
  .violation-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:18px 20px}
  .violation-toolbar h2{margin:0;font-size:17px}
  .violation-count{white-space:nowrap}
  .violation-filter-toolbar{display:flex;align-items:flex-end;flex-wrap:wrap;gap:12px;padding:16px;margin-bottom:16px}
  .violation-filter-field{display:flex;flex:1 1 190px;min-width:160px;flex-direction:column;gap:5px}
  .violation-filter-field.search{flex:2 1 260px}
  .violation-filter-field label{font-size:12px;font-weight:600}
  .violation-filter-field input,.violation-filter-field select{width:100%;min-width:0;height:40px}
  .violation-filter-actions{display:flex;gap:8px;align-items:center}
  .violation-archive-card{padding:0;overflow:hidden}
  .violation-table-wrap{overflow-x:visible}
  .role-main .violation-table{display:table;width:100%;max-width:none;table-layout:fixed;overflow:visible;white-space:normal}
  .role-main .violation-table th,.role-main .violation-table td{white-space:normal}
  .role-main .violation-table th{white-space:nowrap}
  .violation-table{width:100%;table-layout:fixed}
  .violation-table th,.violation-table td{vertical-align:top}
  .violation-table th{white-space:nowrap}
  .violation-table .col-reference{width:17%}
  .violation-table .col-violation{width:28%}
  .violation-table .col-user{width:12%}
  .violation-table .col-barangay{width:13%}
  .violation-table .col-date{width:12%}
  .violation-table .col-status{width:9%}
  .violation-table .col-action{width:9%}
  .role-main .violation-table .violation-reference,
  .role-main .violation-table .violation-date,
  .role-main .violation-table .violation-status,
  .role-main .violation-table .violation-action{white-space:nowrap}
  .violation-title{display:block;font-weight:700;line-height:1.4}
  .violation-meta{display:block;margin-top:4px;color:var(--muted);font-size:11px;line-height:1.45}
  .violation-edit-link{border:0;padding:0;background:none;color:var(--navy);font:inherit;font-size:12px;font-weight:700;white-space:nowrap;cursor:pointer}
  .violation-edit-link::before{content:"\25B6  ";font-size:10px}
  .violation-edit-link:hover{text-decoration:underline}
  .violation-pagination{padding:14px 18px}
  .violation-dialog{width:min(720px,calc(100vw - 32px));max-width:720px;max-height:calc(100dvh - 32px);padding:22px}
  .violation-dialog-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px}
  .violation-dialog-head h2{margin:0;font-size:19px}
  .violation-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
  .violation-form>div{min-width:0}
  .violation-form label{display:block;margin-bottom:5px;font-size:12px;font-weight:600}
  .violation-form input,.violation-form select,.violation-form textarea{width:100%;min-width:0}
  .violation-form textarea{min-height:90px;padding:9px 11px;border:1px solid var(--line);border-radius:8px;background:var(--card);color:var(--ink);font:inherit;resize:vertical}
  .violation-form .wide,.violation-form .actions{grid-column:1/-1}
  .violation-form .actions{display:flex;justify-content:flex-end;gap:8px}
  .violation-form .remarks-field textarea{min-height:68px}
  .violation-errors{margin:0 0 14px;padding-left:20px;color:var(--red);font-size:12px}
  @media(max-width:1023.98px){
    .role-main .violation-table-wrap{overflow-x:auto}
    .role-main .violation-table{min-width:980px}
  }
  @media(max-width:640px){
    .page-heading-row{align-items:flex-start;flex-direction:column}
    .violation-create-button{width:100%}
    .violation-filter-toolbar{align-items:stretch}
    .violation-filter-field,.violation-filter-field.search{flex:1 1 100%;min-width:0}
    .violation-filter-actions{width:100%}
    .violation-filter-actions .btn{flex:1}
    .violation-toolbar{align-items:flex-start;padding:16px;flex-direction:column}
    .violation-form{grid-template-columns:1fr}
    .violation-form .wide,.violation-form .actions{grid-column:auto}
    .violation-dialog{padding:16px}
  }
</style>
@endpush

@section('content')
@php
    $userViolationLabels = [
        'duplicate' => 'Duplicate concern',
        'outside_jurisdiction' => 'Outside municipal jurisdiction',
        'incomplete' => 'Incomplete or unclear details',
        'sexual_harassment' => 'Sexual harassment / explicit content',
        'troll_spam' => 'Trolls / spam / gibberish submission',
        'misinformation' => 'Misinformation / false report',
    ];
    $actionLabels = [
        'warning' => 'Warning',
        '7_day_cooldown' => '7-Day Cooldown',
        'account_suspended' => 'Account Suspended',
    ];
@endphp

<form class="card violation-filter-toolbar" method="GET" action="{{ route('admin.violations.index') }}">
  <div class="violation-filter-field search">
    <label for="violation-search">Search</label>
    <input id="violation-search" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Reference or description">
  </div>
  <div class="violation-filter-field">
    <label for="violation-barangay">Barangay</label>
    <select id="violation-barangay" name="barangay">
      <option value="">All barangays</option>
      @foreach($barangays as $barangay)<option value="{{ $barangay }}" @selected($filters['barangay'] === $barangay)>{{ $barangay }}</option>@endforeach
    </select>
  </div>
  <div class="violation-filter-field">
    <label for="violation-status">Status</label>
    <select id="violation-status" name="status">
      <option value="">All statuses</option>
      @foreach($statuses as $status)<option value="{{ $status }}" @selected($filters['status'] === $status)>{{ ucfirst($status) }}</option>@endforeach
    </select>
  </div>
  <div class="violation-filter-actions">
    <button class="btn primary" type="submit">Filter</button>
    <a class="btn" href="{{ route('admin.violations.index') }}">Reset</a>
  </div>
</form>

<section class="card violation-archive-card" aria-labelledby="archived-records-title">
  <div class="violation-toolbar">
    <h2 id="archived-records-title">Archived records</h2>
    <span class="muted small violation-count">{{ $violations->total() }} {{ \Illuminate\Support\Str::plural('record', $violations->total()) }}</span>
  </div>
  <div class="table-wrap violation-table-wrap">
    <table class="table violation-table">
      <caption>Violation archive</caption>
      <colgroup>
        <col class="col-reference"><col class="col-violation"><col class="col-user"><col class="col-barangay"><col class="col-date"><col class="col-status"><col class="col-action">
      </colgroup>
      <thead>
        <tr><th>REFERENCE</th><th>VIOLATION &amp; ACTIONS</th><th>USER</th><th>BARANGAY</th><th>DATE</th><th>STATUS</th><th>ACTION</th></tr>
      </thead>
      <tbody>
      @forelse($violations as $violation)
        @php
          $violationTitle = $violation->user_id
              ? ($userViolationLabels[$violation->reason] ?? str($violation->reason)->replace('_', ' ')->title())
              : ($categories[$violation->category]['label'] ?? ucfirst($violation->category));
          $actionLabel = $actionLabels[$violation->action_taken] ?? str($violation->action_taken)->replace('_', ' ')->title();
        @endphp
        <tr>
          <td class="violation-reference" data-label="REFERENCE"><strong>{{ $violation->reference }}</strong></td>
          <td data-label="VIOLATION &amp; ACTIONS">
            <strong class="violation-title">{{ $violationTitle }}</strong>
            <span class="violation-meta">
              @if($violation->concern)
                Concern {{ $violation->concern->reference }}
                @if($violation->action_taken)
                  • {{ $actionLabel }}@if($violation->strike_number) (Strike {{ $violation->strike_number }})@endif
                @endif
              @elseif($violation->action_taken)
                {{ $actionLabel }}@if($violation->strike_number) (Strike {{ $violation->strike_number }})@endif
              @endif
            </span>
          </td>
          <td data-label="USER">{{ $violation->user?->name ?? '—' }}</td>
          <td data-label="BARANGAY">{{ $violation->barangay }}</td>
          <td class="violation-date" data-label="DATE">{{ $violation->occurred_at->format('M j, Y') }}</td>
          <td class="violation-status" data-label="STATUS"><span class="pill {{ $violation->status === 'resolved' ? 'green' : ($violation->status === 'dismissed' ? 'grey' : 'warning') }}">{{ ucfirst($violation->status) }}</span></td>
          <td class="violation-action" data-label="ACTION"><button class="violation-edit-link" type="button" data-open="editViolation{{ $violation->id }}">Edit record</button></td>
        </tr>
      @empty
        <tr><td colspan="7" class="muted empty">No violation records match these filters.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  <div class="violation-pagination">{{ $violations->links() }}</div>
</section>

<dialog id="createViolation" class="dialog violation-dialog" aria-labelledby="create-violation-title">
  <div class="violation-dialog-head">
    <h2 id="create-violation-title">Record a violation</h2>
    <button class="dialog-close" type="button" aria-label="Close dialog" onclick="this.closest('dialog').close()">×</button>
  </div>
  @if(old('violation_form') === 'create' && $errors->any())
    <ul class="violation-errors" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
  @endif
  <form class="violation-form" method="POST" action="{{ route('admin.violations.store') }}">
    @csrf
    <input type="hidden" name="violation_form" value="create">
    <div><label for="new-violation-barangay">Barangay</label>
      <select id="new-violation-barangay" name="barangay" required>
        <option value="">Select barangay</option>
        @foreach($barangays as $barangay)<option value="{{ $barangay }}" @selected(old('barangay') === $barangay)>{{ $barangay }}</option>@endforeach
      </select>
    </div>
    <div><label for="new-violation-category">Violation type</label>
      <select id="new-violation-category" name="category" required>
        <option value="">Select type</option>
        @foreach($categories as $key => $category)
          @if($category['selectable'] ?? true)<option value="{{ $key }}" @selected(old('category') === $key)>{{ $category['label'] }}</option>@endif
        @endforeach
      </select>
    </div>
    <div><label for="new-violation-date">Occurrence date</label><input id="new-violation-date" type="date" name="occurred_at" value="{{ old('occurred_at', now()->toDateString()) }}" required></div>
    <div><label for="new-violation-status">Status</label>
      <select id="new-violation-status" name="status" required>
        @foreach($statuses as $status)<option value="{{ $status }}" @selected(old('status', 'open') === $status)>{{ ucfirst($status) }}</option>@endforeach
      </select>
    </div>
    <div class="wide"><label for="new-violation-description">Description</label><textarea id="new-violation-description" name="description" maxlength="5000" required>{{ old('description') }}</textarea></div>
    <div class="actions">
      <button class="btn" type="button" onclick="this.closest('dialog').close()">Cancel</button>
      <button class="btn primary" type="submit">Save violation</button>
    </div>
  </form>
</dialog>

@foreach($violations as $violation)
<dialog id="editViolation{{ $violation->id }}" class="dialog violation-dialog" aria-labelledby="edit-violation-title-{{ $violation->id }}">
  <div class="violation-dialog-head">
    <h2 id="edit-violation-title-{{ $violation->id }}">Edit record <span class="muted small">{{ $violation->reference }}</span></h2>
    <button class="dialog-close" type="button" aria-label="Close dialog" onclick="this.closest('dialog').close()">×</button>
  </div>
  @if(old('violation_form') === 'edit-'.$violation->id && $errors->any())
    <ul class="violation-errors" role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
  @endif
  <form class="violation-form" method="POST" action="{{ route('admin.violations.update', $violation) }}">
    @csrf
    @method('PUT')
    <input type="hidden" name="violation_form" value="edit-{{ $violation->id }}">
    <div><label for="barangay-{{ $violation->id }}">Barangay</label>
      <select id="barangay-{{ $violation->id }}" name="barangay" required>
        @foreach($barangays as $barangay)<option value="{{ $barangay }}" @selected(old('barangay', $violation->barangay) === $barangay)>{{ $barangay }}</option>@endforeach
      </select>
    </div>
    <div><label for="category-{{ $violation->id }}">Violation type</label>
      <select id="category-{{ $violation->id }}" name="category" required>
        @if($violation->category === 'user_violation')<option value="user_violation" @selected(old('category', $violation->category) === 'user_violation')>User violation</option>@endif
        @foreach($categories as $key => $category)
          @if($category['selectable'] ?? true)<option value="{{ $key }}" @selected(old('category', $violation->category) === $key)>{{ $category['label'] }}</option>@endif
        @endforeach
      </select>
    </div>
    <div><label for="date-{{ $violation->id }}">Occurrence date</label><input id="date-{{ $violation->id }}" type="date" name="occurred_at" value="{{ old('occurred_at', $violation->occurred_at->toDateString()) }}" required></div>
    <div><label for="status-{{ $violation->id }}">Status</label>
      <select id="status-{{ $violation->id }}" name="status" required>
        @foreach($statuses as $status)<option value="{{ $status }}" @selected(old('status', $violation->status) === $status)>{{ ucfirst($status) }}</option>@endforeach
      </select>
    </div>
    @if($violation->remarks)
      <div class="wide remarks-field"><label for="remarks-{{ $violation->id }}">Original remarks</label><textarea id="remarks-{{ $violation->id }}" readonly>{{ $violation->remarks }}</textarea></div>
    @endif
    <div class="wide"><label for="description-{{ $violation->id }}">Description</label><textarea id="description-{{ $violation->id }}" name="description" maxlength="5000" required>{{ old('description', $violation->description) }}</textarea></div>
    <div class="actions">
      <button class="btn" type="button" onclick="this.closest('dialog').close()">Cancel</button>
      <button class="btn primary" type="submit">Save changes</button>
    </div>
  </form>
</dialog>
@endforeach
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const form = @json(old('violation_form'));
    if (form === 'create') {
      document.getElementById('createViolation')?.showModal();
    } else if (typeof form === 'string' && form.indexOf('edit-') === 0) {
      document.getElementById('editViolation' + form.slice(5))?.showModal();
    }
  });
</script>
@endpush
