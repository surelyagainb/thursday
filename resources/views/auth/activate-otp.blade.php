@extends('layouts.auth-split')
@section('title', 'Activate account')
@section('auth-card-class', 'activation-card')

@push('styles')
<style>
    .activation-card { --vic-navy: #0B2A5B; --vic-navy-hover: #081F45; }
    .activation-card .split-heading { color: #0B2A5B; }
</style>
@endpush

@section('content')
<h1 class="split-heading">Activate your account</h1>
<p class="split-lead">Enter the code sent to {{ $maskedEmail }} and choose a new password.</p>

@if(session('status'))
    <div class="split-callout">{{ session('status') }}</div>
@endif

<form method="POST" action="{{ route('activation.verify') }}" novalidate data-server-validation>
    @csrf
    <div class="split-field">
        <label for="otp">6-digit email code *</label>
        <input id="otp" class="split-otp-box" type="text" name="otp" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" required autofocus autocomplete="one-time-code" placeholder="000000">
        @error('otp')<div class="split-error">{{ $message }}</div>@enderror
    </div>
    <div class="split-field">
        <label for="password">New password *</label>
        <input id="password" type="password" name="password" minlength="8" autocomplete="new-password" required placeholder="{{ \App\Support\PasswordPolicy::PLACEHOLDER }}" pattern="{{ \App\Support\PasswordPolicy::PATTERN }}" title="{{ \App\Support\PasswordPolicy::TITLE }}">
        @error('password')<div class="split-error">{{ $message }}</div>@enderror
    </div>
    <div class="split-field">
        <label for="password_confirmation">Confirm new password *</label>
        <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required placeholder="Re-enter your new password">
    </div>
    <p class="split-hint">Use at least 8 characters, including letters, numbers and a special character.</p>
    <button type="submit" class="split-btn split-btn-navy">Verify code and activate</button>
</form>

<form method="POST" action="{{ route('activation.resend') }}" class="split-center-note">
    @csrf
    <button type="submit" class="split-inline-action">Resend OTP</button>
</form>
@endsection
