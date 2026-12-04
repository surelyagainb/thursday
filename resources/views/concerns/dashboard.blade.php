@extends('layouts.citizen')
@section('title', 'My concerns')

@section('content')
@php $cats = config('concerns.categories'); @endphp
<div class="citizen-dashboard">
  <section class="citizen-dashboard-hero" aria-labelledby="citizen-dashboard-title">
    <div class="citizen-dashboard-hero-copy">
      <p class="citizen-dashboard-kicker">Citizen concern portal</p>
      <h1 id="citizen-dashboard-title">My concerns, all in one place.</h1>
      <p class="citizen-dashboard-intro">Track your reports through municipal review, or submit a new waste and sanitation concern in a few simple steps.</p>
      <div class="citizen-dashboard-actions">
        <a class="btn citizen-dashboard-primary" href="{{ route('concerns.create') }}">Submit a concern <span aria-hidden="true">→</span></a>
        <a class="citizen-dashboard-secondary" href="#recent-concerns">View my submissions <span aria-hidden="true">↓</span></a>
      </div>
    </div>
  </section>

  <section class="dashboard-overview" aria-labelledby="dashboard-overview-title">
    <div class="dashboard-section-heading">
      <div>
        <p class="dashboard-eyebrow">Your activity</p>
        <h2 id="dashboard-overview-title">Report overview</h2>
      </div>
    </div>
    <div class="stats">
      <a class="card stat {{ !($filters['status'] ?? '') ? 'active-kpi' : '' }}" href="{{ route('citizen.dashboard') }}">
        <div class="lbl">My Concerns</div><div class="num">{{ $stats['total'] }}</div><div class="detail">All submissions</div>
      </a>
      <a class="card stat {{ ($filters['status'] ?? '') === 'under_review' ? 'active-kpi' : '' }}" href="{{ route('citizen.dashboard', ['status' => 'under_review']) }}">
        <div class="lbl">Under Review</div><div class="num">{{ $stats['under_review'] }}</div><div class="detail">Need follow-up</div>
      </a>
      <a class="card stat" href="{{ route('concerns.ordinances') }}">
        <div class="lbl">Ordinances</div><div class="num">{{ $ordinanceCount }}</div><div class="detail">Available to citizens</div>
      </a>
      <a class="card stat {{ ($filters['status'] ?? '') === 'resolved' ? 'active-kpi' : '' }}" href="{{ route('citizen.dashboard', ['status' => 'resolved']) }}">
        <div class="lbl">Resolved</div><div class="num">{{ $stats['resolved'] }}</div><div class="detail">Completed</div>
      </a>
    </div>
  </section>

  <section class="card dashboard-recent" id="recent-concerns" aria-labelledby="recent-concerns-title">
    <div class="card-head">
      <div>
        <p class="dashboard-eyebrow">Report history</p>
        <h2 id="recent-concerns-title">{{ $filtered ? 'Search results' : 'My recent submissions' }}</h2>
      </div>
      <a class="btn primary" href="{{ route('concerns.create') }}">+ Submit a concern</a>
    </div>

    <form class="filters" method="GET" action="{{ route('citizen.dashboard') }}">
      <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search reference, barangay or keywords" aria-label="Search">
      <select name="category" aria-label="Category">
        <option value="">All categories</option>
        @foreach($cats as $key => $c)
          @if($c['selectable'] ?? true)<option value="{{ $key }}" @selected(($filters['category'] ?? '') === $key)>{{ $c['label'] }}</option>@endif
        @endforeach
      </select>
      <select name="status" aria-label="Status">
        <option value="">All statuses</option>
        <option value="under_review" @selected(($filters['status'] ?? '') === 'under_review')>Under Review</option>
        <option value="reviewed" @selected(($filters['status'] ?? '') === 'reviewed')>Reviewed</option>
        <option value="resolved" @selected(($filters['status'] ?? '') === 'resolved')>Resolved</option>
      </select>
      <select name="barangay" aria-label="Barangay">
        <option value="">All barangays</option>
        @foreach(config('concerns.barangays') as $b)
          <option value="{{ $b }}" @selected(($filters['barangay'] ?? '') === $b)>{{ $b }}</option>
        @endforeach
      </select>
      <button type="submit" class="btn primary">Filter</button>
      @if($filtered)<a class="btn" href="{{ route('citizen.dashboard') }}">Reset</a>@endif
    </form>

    @if($recent->isEmpty())
      <div class="dashboard-empty-state" role="status">
        <span class="dashboard-empty-icon" aria-hidden="true">+</span>
        <h3>{{ $filtered ? 'No matching concerns' : 'No concerns yet' }}</h3>
        <p>{{ $filtered ? 'Try adjusting or resetting your filters.' : 'When you submit a concern, its status and updates will appear here.' }}</p>
        @unless($filtered)<a class="btn primary" href="{{ route('concerns.create') }}">Submit your first concern</a>@endunless
      </div>
    @else
      @if($filtered)<div class="hint" style="margin:10px 0 0">{{ $recent->total() }} {{ \Illuminate\Support\Str::plural('concern', $recent->total()) }} found</div>@endif
      <div class="table-wrap">
        <table class="dtable responsive-table concern-list-table" data-sortable>
          <caption>My concerns</caption>
          <colgroup><col style="width:20%"><col style="width:42%"><col style="width:18%"><col style="width:20%"></colgroup>
          <thead><tr><th scope="col" data-sort-type="text">REFERENCE &amp; DATE</th><th scope="col" data-sort-type="text">CONCERN &amp; CATEGORY</th><th scope="col" data-sort-type="text">ACTION</th><th scope="col" data-sort-type="text">LOCATION</th></tr></thead>
          <tbody>
          @foreach($recent as $c)
            @php($categoryLabels = collect($c->categoryKeys())->map(fn ($key) => $cats[$key]['label'] ?? ucfirst($key))->implode(' · '))
            <tr class="clickable" data-href="{{ route('concerns.status', ['ref' => $c->reference]) }}">
              <td data-label="REFERENCE &amp; DATE" data-sort="{{ $c->reference }}">
                <a class="ref-link concern-list-reference" href="{{ route('concerns.status', ['ref' => $c->reference]) }}">{{ $c->reference }}</a>
                <span class="concern-list-date">{{ $c->submitted_at->format('j M Y') }}</span>
              </td>
              <td data-label="CONCERN &amp; CATEGORY" data-sort="{{ $c->description }}">
                <span class="concern-list-description">{{ \Illuminate\Support\Str::limit($c->description, 180) }}</span>
                <span class="concern-category-tag" title="{{ $categoryLabels }}">{{ $categoryLabels }}</span>
              </td>
              <td data-label="ACTION" data-sort="{{ $c->decision === 'confirmed' ? 'Approved' : ($c->decision === 'rejected' ? 'Disapproved' : ($c->decision === 'unmatched' ? 'Disapproved' : 'Pending')) }}">
                @if($c->decision === 'confirmed')
                  <span class="badge green concern-list-action">Approved</span>
                @elseif(in_array($c->decision, ['rejected', 'unmatched'], true))
                  <span class="badge red concern-list-action">Disapproved</span>
                @else
                  <span class="badge review concern-list-action">Pending review</span>
                @endif
                <a class="concern-list-review" href="{{ route('concerns.status', ['ref' => $c->reference]) }}">Review</a>
              </td>
              <td data-label="LOCATION" data-sort="{{ $c->barangay }}">
                <span class="concern-list-location">{{ $c->barangay }}</span>
                <span class="concern-list-reporter">Reporter: {{ $c->registered_barangay ?: ($c->user?->barangay?->name ?: 'Not recorded') }}</span>
              </td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>

      @if($recent->hasPages())
        <div class="pager">
          @if($recent->onFirstPage())<span>Previous</span>@else<a href="{{ $recent->previousPageUrl() }}">Previous</a>@endif
          <span class="muted">Page {{ $recent->currentPage() }} of {{ $recent->lastPage() }}</span>
          @if($recent->hasMorePages())<a href="{{ $recent->nextPageUrl() }}">Next</a>@else<span>Next</span>@endif
        </div>
      @endif
      <div class="hint" style="margin-top:12px">Select a reference number to see its full progress.</div>
    @endif
  </section>
</div>
@endsection
