@extends('layouts.auth-split')
@section('title', 'Verify your email')

@section('content')
<a class="split-back-link" href="{{ route('citizen-id.recovery.form') }}">← Back</a>
<p class="split-eyebrow">CITIZEN ACCOUNT LOOKUP</p>
<h1 class="split-heading">Verify your email address</h1>
<p class="split-lead">Confirm that you can receive mail at <strong>{{ $email }}</strong> to continue your Citizen ID request.</p>

<div class="split-callout">
    Your address will not be linked to a citizen record until you confirm below.
</div>

<form method="POST" action="{{ request()->fullUrl() }}">
    @csrf
    <button type="submit" class="split-btn split-btn-navy">Verify email and send my Citizen ID</button>
</form>
@endsection
