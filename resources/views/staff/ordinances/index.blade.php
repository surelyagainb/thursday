{{-- Ordinance register: search, filters, the list, and a pop-up form to add a new ordinance. --}}
@extends('layouts.staff')
@section('title', 'Ordinance Management')
@section('crumb', 'Ordinance management')

@section('content')
@php
  $cats = config('concerns.categories');
  $publisherError = $errors->first('published_by') ?: $errors->first('published_by.*');
  $selectedPublishers = collect(old('published_by', [auth()->id()]))->map(fn ($id) => (string) $id)->all();
@endphp
<div class="page-head">
  <div>
    <h1>Ordinance management</h1>
    <p>All SB members can upload ordinances and review system-generated recommendations across every category.</p>
  </div>
  <div class="row gap"><button class="btn primary" type="button" data-open="newOrd">+ New ordinance</button></div>
</div>

@if(\App\Models\Ordinance::where('number', 'like', 'Demo Ordinance%')->exists())
  <div class="callout amber mb"><b>Demo data</b>Ordinances named "Demo Ordinance" are sample text for testing. They are not official records of the municipality.</div>
@endif

<form class="filters card ordinance-standard-filters" method="GET" action="{{ route('staff.ordinances.index') }}">
  <div><label for="fq">Search</label><input type="search" id="fq" name="q" value="{{ $filters['q'] }}" placeholder="Number or title"></div>
  <div><label for="fy">Fiscal year</label>
    <select id="fy" name="fiscal_year"><option value="">All fiscal years</option>
      @foreach($fiscalYears as $year)<option value="{{ $year }}" @selected($filters['fiscal_year'] === (string) $year)>{{ $year }}</option>@endforeach
    </select></div>
  <div><label for="fp">SB member</label>
    <select id="fp" name="published_by"><option value="">All SB members</option>
      @foreach($publishers as $name)<option value="{{ $name }}" @selected($filters['published_by'] === $name)>{{ $name }}</option>@endforeach
    </select></div>
  <div><label for="fc">Category</label>
    <select id="fc" name="category"><option value="">All categories</option>
      @foreach($cats as $k => $c)@if($c['selectable'] ?? true)<option value="{{ $k }}" @selected($filters['category'] === $k)>{{ $c['label'] }}</option>@endif @endforeach
    </select></div>
  <div><label for="fs">Status</label>
    <select id="fs" name="status"><option value="">All statuses</option>
      @foreach(\App\Models\Ordinance::STATUSES as $s)<option @selected($filters['status'] === $s)>{{ $s }}</option>@endforeach
    </select></div>
  <div class="btns"><button class="btn primary" type="submit">Filter</button><a class="btn" href="{{ route('staff.ordinances.index') }}">Reset</a></div>
</form>

<section class="card flush mb">
  <div class="ordinance-register-heading"><h2>Ordinance register</h2><p class="muted small">Showing {{ $ordinances->firstItem() ?? 0 }}–{{ $ordinances->lastItem() ?? 0 }} of {{ $ordinances->total() }} ordinances</p></div>
  <div class="table-wrap">
    <table class="table ordinance-register-table">
      <colgroup>
        <col class="ordinance-number-column">
        <col class="ordinance-title-column">
        <col class="ordinance-year-column">
        <col class="ordinance-category-column">
        <col class="ordinance-status-column">
      </colgroup>
      <thead><tr><th>Ordinance no.</th><th>Title</th><th>Fiscal year</th><th>Category</th><th>Status</th></tr></thead>
      <tbody>
      @forelse($ordinances as $o)
        <tr class="clickable" data-href="{{ route('staff.ordinances.show', $o) }}"><td><b>{{ $o->number }}</b></td><td><div class="ordinance-register-title">{{ $o->title }}</div></td>
          <td>{{ $o->enacted_on?->format('Y') ?? 'Not recorded' }}</td>
          <td><div class="chips"><span class="chip {{ $cats[$o->category]['cls'] ?? 'other' }}">{{ $cats[$o->category]['label'] ?? $o->category }}</span></div></td>
          <td><span class="badge {{ $o->statusClass() }}">{{ $o->status }}</span></td></tr>
      @empty
        <tr><td colspan="5" class="empty">No ordinances match your filters.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @if($ordinances->hasPages())
    <nav class="ordinance-pagination" aria-label="Ordinance pages">
      <span class="muted small">Page {{ $ordinances->currentPage() }} of {{ $ordinances->lastPage() }}</span>
      <div class="row gap">
        @if($ordinances->previousPageUrl())
          <a class="btn small-btn" href="{{ $ordinances->previousPageUrl() }}" rel="prev">Previous</a>
        @else
          <span class="btn small-btn off" aria-disabled="true">Previous</span>
        @endif
        @if($ordinances->nextPageUrl())
          <a class="btn small-btn" href="{{ $ordinances->nextPageUrl() }}" rel="next">Next</a>
        @else
          <span class="btn small-btn off" aria-disabled="true">Next</span>
        @endif
      </div>
    </nav>
  @endif
</section>

@endsection

@push('modals')
{{-- New ordinance pop-up (reopens by itself if something was not accepted) --}}
<div class="modal-back {{ $errors->hasAny(['number', 'title', 'enacted_on', 'published_by', 'published_by.*', 'category', 'keywords', 'file']) ? 'open' : '' }}" id="newOrd" role="dialog" aria-modal="true" aria-labelledby="nTitle">
  <form class="modal ordinance-form-grid ordinance-new-modal" method="POST" action="{{ route('staff.ordinances.store') }}" enctype="multipart/form-data">
    @csrf
    <div class="modal-head ordinance-form-span-two"><h2 id="nTitle">New ordinance</h2><button type="button" data-close aria-label="Close">×</button></div>
    <div class="ordinance-form-field">
      <label for="nNo">Ordinance number *</label>
      <input type="text" id="nNo" name="number" value="{{ old('number') }}" maxlength="40" placeholder="e.g. Ordinance No. 2026-003" class="{{ $errors->has('number') ? 'invalid' : '' }}" @if($errors->has('number')) aria-invalid="true" aria-describedby="nNoError" @endif>
      @error('number')<div class="error show" id="nNoError" role="alert">{{ $message }}</div>@enderror
    </div>
    <div class="ordinance-form-field">
      <label for="nEnacted">Date enacted (used for fiscal-year filters)</label>
      <input type="date" id="nEnacted" name="enacted_on" value="{{ old('enacted_on') }}" class="{{ $errors->has('enacted_on') ? 'invalid' : '' }}" @if($errors->has('enacted_on')) aria-invalid="true" aria-describedby="nEnactedError" @endif>
      @error('enacted_on')<div class="error show" id="nEnactedError" role="alert">{{ $message }}</div>@enderror
    </div>
    <div class="ordinance-form-field ordinance-form-span-two">
      <label for="nTitleIn">Title *</label>
      <textarea id="nTitleIn" class="ordinance-title-input {{ $errors->has('title') ? 'invalid' : '' }}" name="title" rows="3" maxlength="255" placeholder="Enter the full ordinance title" @if($errors->has('title')) aria-invalid="true" aria-describedby="nTitleError" @endif>{{ old('title') }}</textarea>
      @error('title')<div class="error show" id="nTitleError" role="alert">{{ $message }}</div>@enderror
    </div>

    <div class="ordinance-form-field ordinance-form-span-two">
      <fieldset id="nPublisher" class="ordinance-author-picker {{ $publisherError ? 'invalid' : '' }}" aria-describedby="nPublisherHint{{ $publisherError ? ' nPublisherError' : '' }}" aria-required="true">
        <legend>Authors / published by *</legend>
        @forelse($sbMembers as $member)
          <label class="ordinance-author-option" for="nPublisher-{{ $member->id }}">
            <input id="nPublisher-{{ $member->id }}" type="checkbox" name="published_by[]" value="{{ $member->id }}" @checked(in_array((string) $member->id, $selectedPublishers, true))>
            <span>{{ $member->name }}@if(! $member->is_active)<small>{{ ucfirst($member->status ?: 'inactive') }}</small>@endif</span>
          </label>
        @empty
          <p class="muted small">No SB member accounts are available.</p>
        @endforelse
      </fieldset>
      <p class="hint" id="nPublisherHint">Choose all SB member accounts who authored this ordinance.</p>
      @if($publisherError)<div class="error show" id="nPublisherError" role="alert">{{ $publisherError }}</div>@endif
    </div>

    <div class="ordinance-form-field">
      <label for="nCat">Category</label>
      <select id="nCat" name="category" class="{{ $errors->has('category') ? 'invalid' : '' }}" @if($errors->has('category')) aria-invalid="true" aria-describedby="nCatError" @endif>@foreach($cats as $k => $c)@if($c['selectable'] ?? true)<option value="{{ $k }}" @selected(old('category') === $k)>{{ $c['label'] }}</option>@endif @endforeach</select>
      @error('category')<div class="error show" id="nCatError" role="alert">{{ $message }}</div>@enderror
    </div>
    <div class="ordinance-form-field">
      <label for="nKw">Keywords *</label>
      <input type="text" id="nKw" name="keywords" value="{{ old('keywords') }}" maxlength="500" placeholder="Separate with commas, e.g. noise, karaoke, loud" class="{{ $errors->has('keywords') ? 'invalid' : '' }}" @if($errors->has('keywords')) aria-invalid="true" aria-describedby="nKwError" @endif>
      @error('keywords')<div class="error show" id="nKwError" role="alert">{{ $message }}</div>@enderror
    </div>

    <div class="ordinance-form-field ordinance-form-span-two">
      <label for="nFile">Ordinance PDF</label>
      <div class="ordinance-file-control" data-file-picker>
        <div class="ordinance-file-row">
          <input type="file" id="nFile" name="file" accept=".pdf,application/pdf" required class="{{ $errors->has('file') ? 'invalid' : '' }}" @if($errors->has('file')) aria-invalid="true" aria-describedby="nFileError" @endif data-file-input>
          <button class="btn small-btn ordinance-file-clear" type="button" data-file-clear hidden>Remove selected file</button>
        </div>
        <p class="hint ordinance-file-hint" data-file-status aria-live="polite">Choose a PDF up to 20 MB.</p>
      </div>
      @error('file')<div class="error show" id="nFileError" role="alert">{{ $message }}</div>@enderror
    </div>

    <p class="muted small ordinance-form-note ordinance-form-span-two">Submitted ordinances are saved as <b>Active</b>. You can edit an ordinance afterward to set it to Pending effectivity, Amended, or Inactive.</p>
    <div class="modal-actions ordinance-form-span-two">
      <button class="btn" type="button" data-close>Cancel</button>
      <button class="btn primary" type="submit">Save ordinance</button>
    </div>
  </form>
</div>
@endpush
