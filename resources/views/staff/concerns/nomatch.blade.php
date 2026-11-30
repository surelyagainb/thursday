{{-- A concern with no suggested ordinance: link one by hand, flag a new ordinance, or mark it unmatched. --}}
@extends('layouts.staff')
@section('title', 'No Ordinance Found')
@section('crumb', 'No ordinance found')

@section('content')
@php
    $cats = config('concerns.categories');
    [$label, $cls] = $concern->staffStatus();
    $primaryReviewers = $concern->primaryReviewers();
    $isEnvironmentConcern = $concern->isEnvironmentRelated();
    $isEnvironmentCommitteeMember = auth()->user()->isEnvironmentCommitteeMember();
    $canDecide = ! $isEnvironmentConcern || $isEnvironmentCommitteeMember;
@endphp
<x-back-link :href="route('staff.concerns.index')" label="Back to all concerns" />

<section class="card mb">
  <div class="row between">
    <div><div class="eyebrow">Concern reference</div><h1 class="refnum">{{ $concern->reference }}</h1></div>
    <div class="row gap"><span class="badge {{ $cls }}">{{ $label }}</span></div>
  </div>
  <p class="quote">“{{ $concern->description }}”</p>
  <div class="meta-row"><span>Submitted {{ $concern->submitted_at->format('j M Y, h:i A') }}</span><span>•</span><span>{{ $concern->barangay }}{{ $concern->location ? ' • '.$concern->location : '' }}</span></div>
  @if($concern->user?->psn)
    <div class="meta-row"><span>Citizen PSN {{ $concern->user->maskedPsn() }}</span></div>
  @endif
  <div class="chips">@foreach($concern->categoryKeys() as $k)<span class="chip {{ $cats[$k]['cls'] }}">{{ $cats[$k]['label'] }}</span>@endforeach</div>
  @if($primaryReviewers)
    <div class="concern-primary-reviewers">
      <div class="eyebrow">Primary reviewers</div>
      <div class="chips">@foreach($primaryReviewers as $reviewer)<span class="chip">{{ $reviewer }}</span>@endforeach</div>
    </div>
  @endif
  @if($isEnvironmentConcern)
    <div class="callout {{ $canDecide ? 'green' : 'amber' }} mt">
      @if($canDecide)
        You are assigned to the Environment Committee and may approve or disapprove this concern.
      @else
        View only: only SB members assigned to the Environment Committee may approve or disapprove Environment-sector concerns.
      @endif
    </div>
  @endif
</section>

<section class="card mb">
  <h2>No ordinance found</h2>
  <p class="muted">None of the ordinances on file matched the category or words in this concern. That can mean the topic is not covered yet, or the citizen used different words.</p>

  @if($concern->reviewed_at)
    <div class="callout green mt"><b>{{ $concern->decision === 'unmatched' ? 'Marked as unmatched' : 'Ordinance linked manually' }}</b>
      {{ $concern->matchedOrdinance ? $concern->matchedOrdinance->title.' • ' : '' }}{{ $concern->reviewed_at->format('j M Y, h:i A') }}
      @if($concern->rejection_reason)<br><b>Reason:</b> {{ $concern->rejection_reason }}@endif
    </div>
  @endif
  @if($concern->suggest_new)
    <div class="callout mt"><b>Suggested for a new ordinance</b>This concern is flagged for the Sangguniang Bayan.</div>
  @endif

  <div class="callout amber mt"><b>Recommended next steps</b>
    @if($isEnvironmentConcern)
      Read the concern again and check the ordinance list for a related topic. An SB member assigned to the Environment Committee may approve it by linking an ordinance or disapprove it with a written reason.
    @else
      Read the concern again and check the ordinance list for a related topic. If nothing applies, flag it as a possible new ordinance or mark it as unmatched.
    @endif
  </div>

  @if($canDecide)
    <div class="row mt">
      @unless($isEnvironmentConcern)
        <form class="inline-form" method="POST" action="{{ route('staff.concerns.suggest', $concern) }}">@csrf<button class="btn primary" type="submit">Suggest new ordinance</button></form>
      @endunless
      <button class="btn outline" type="button" data-open="link">{{ $isEnvironmentConcern ? 'Approve concern' : 'Manually link ordinance' }}</button>
      <button class="btn danger" type="button" data-open="unmatchedConcern">{{ $isEnvironmentConcern ? 'Disapprove concern' : 'Mark as unmatched' }}</button>
    </div>
  @else
    <p class="muted mt">This concern can be viewed but not edited from your account.</p>
  @endif
</section>

<section class="card"><h2>Activity</h2><div class="mt">@include('partials.timeline', ['concern' => $concern])</div></section>
@endsection

@push('modals')
{{-- Manual link pop-up --}}
@if($canDecide)
  <div class="modal-back {{ $errors->hasAny(['ordinance_id', 'reason']) ? 'open' : '' }}" id="link" role="dialog" aria-modal="true" aria-labelledby="lTitle">
    <form class="modal" method="POST" action="{{ route('staff.concerns.link', $concern) }}">
      @csrf
      <div class="modal-head"><h2 id="lTitle">{{ $isEnvironmentConcern ? 'Approve concern' : 'Manually link ordinance' }}</h2><button type="button" data-close aria-label="Close">×</button></div>
      <p class="muted">Pick the ordinance that staff believe applies to this concern.</p>
      <label for="lOrd">Ordinance</label>
      <select id="lOrd" name="ordinance_id">@foreach($ordinances as $o)<option value="{{ $o->id }}">{{ $o->title }}</option>@endforeach</select>
      <label for="lWhy">Message (optional)</label>
      <textarea id="lWhy" name="reason" maxlength="500" placeholder="Add a message for the citizen.">{{ old('reason') }}</textarea>
      <div class="modal-actions">
        <button class="btn" type="button" data-close>Cancel</button>
        <button class="btn primary" type="submit">{{ $isEnvironmentConcern ? 'Approve concern' : 'Link ordinance' }}</button>
      </div>
    </form>
  </div>

  <div class="modal-back {{ $errors->has('rejection_reason') ? 'open' : '' }}" id="unmatchedConcern" role="dialog" aria-modal="true" aria-labelledby="unmatchedTitle">
      <form class="modal" method="POST" action="{{ route('staff.concerns.unmatched', $concern) }}">
        @csrf
        <div class="modal-head"><h2 id="unmatchedTitle">{{ $isEnvironmentConcern ? 'Disapprove concern' : 'Mark as unmatched' }}</h2><button type="button" data-close aria-label="Close">×</button></div>
        <label for="unmatchedReason">{{ $isEnvironmentConcern ? 'Reason for disapproval' : 'Reason' }} *</label>
        <textarea id="unmatchedReason" name="rejection_reason" data-min-words="21" maxlength="1000" required placeholder="Explain your decision in at least 21 words.">{{ old('rejection_reason') }}</textarea>
        <div class="hint"><span id="unmatchedReasonCount">0</span> words · more than 20 required</div>
        @error('rejection_reason')<div class="error show">{{ $message }}</div>@enderror
        <div class="modal-actions">
          <button class="btn" type="button" data-close>Cancel</button>
          <button class="btn danger" type="submit">{{ $isEnvironmentConcern ? 'Disapprove concern' : 'Mark as unmatched' }}</button>
        </div>
      </form>
  </div>
@endif
@endpush
@if($canDecide)
  @push('scripts')
    <script>
      const unmatchedReason=document.getElementById("unmatchedReason");
      const unmatchedReasonCount=document.getElementById("unmatchedReasonCount");
      if(unmatchedReason){
        const countWords=value=>(value.match(/[\p{L}\p{N}]+(?:['’][\p{L}\p{N}]+)*/gu)||[]).length;
        const update=()=>{
          const words=countWords(unmatchedReason.value);
          unmatchedReasonCount.textContent=words;
          unmatchedReason.setCustomValidity(words>20?"Please provide a reason with more than 20 words.":"");
        };
        unmatchedReason.addEventListener("input",update);update();
      }
    </script>
  @endpush
@endif
