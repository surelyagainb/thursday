@extends('layouts.auth-split')
@section('title', 'Activate your citizen account')

@section('content')
<a class="split-back-link" href="{{ route('login') }}">Back to sign in</a>
<p class="split-eyebrow">CITIZEN ACCOUNT ACTIVATION</p>
<h1 class="split-heading">Activate your account</h1>
<p class="split-lead">Enter the email address Municipal Hall registered for your citizen account. We will email you a one-time sign-in code.</p>

@if(session('status'))
    <div class="split-callout">{{ session('status') }}</div>
@endif

<form method="POST" action="{{ route('citizen.activate.send') }}" novalidate data-server-validation>
    @csrf
    <div class="split-field">
        <label for="email">Citizen account email *</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="you@example.com">
        @error('email')<div class="split-error">{{ $message }}</div>@enderror
    </div>

    <button type="submit" class="split-btn split-btn-navy">Send email OTP</button>
</form>

<p class="split-center-note" style="margin-top:20px">
    The code expires in 10 minutes. After your first sign-in, you will set a password for future logins.
</p>
@endsection
