@extends('layouts.auth-split')
@section('title', 'Sign in')

@section('content')
@php
    $showCitizenOtp = session('citizen_otp_identity')
        || old('email')
        || $errors->has('otp')
        || $errors->has('email');
@endphp

@if($showCitizenOtp)
    <h1 class="split-heading">Activate your account</h1>
    <p class="split-lead">Enter the 6-digit code sent to your registered citizen account email to activate your account and sign in.</p>
@else
    <h1 class="split-heading">Sign in</h1>
    <p class="split-lead">Enter your registered email address and password.</p>
@endif

@if(session('status'))
    <div class="split-callout">{{ session('status') }}</div>
@endif

@if($showCitizenOtp)
    <form method="POST" action="{{ route('login.citizen-otp') }}" novalidate data-server-validation>
        @csrf
        <div class="split-field">
            <label for="email">Citizen account email *</label>
            <input id="email" type="email" name="email" value="{{ old('email', session('citizen_otp_identity', '')) }}" required autocomplete="email" placeholder="you@example.com">
            @error('email')<div class="split-error">{{ $message }}</div>@enderror
        </div>
        <div class="split-field">
            <label for="otp">6-digit activation code</label>
            <input id="otp" type="text" name="otp" inputmode="numeric" maxlength="6" required autofocus autocomplete="one-time-code" placeholder="0 0 0 0 0 0">
            @error('otp')<div class="split-error">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="split-btn split-btn-gold">Activate account &amp; sign in</button>
    </form>

    <p class="split-center-note" style="margin-top:20px">
        <a class="split-link" href="{{ route('citizen.activate') }}">Request another activation code</a>
        <span aria-hidden="true">·</span>
        <a class="split-link" href="{{ route('login') }}">Back to password sign in</a>
    </p>
@else
<form method="POST" action="{{ route('login.attempt') }}" novalidate data-server-validation>
    @csrf

    <div class="split-field">
        <label for="identity">Email address *</label>
        <input id="identity" type="text" name="identity" value="{{ old('identity') }}" required autofocus autocomplete="username" placeholder="you@example.com">
        @error('identity')<div class="split-error">{{ $message }}</div>@enderror
    </div>

    <div class="split-field">
        <label for="password">Password</label>
        <div class="password-wrap">
            <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Enter your password">
            <button type="button" class="password-toggle" data-password-toggle="password">Show</button>
        </div>
        @error('password')<div class="split-error">{{ $message }}</div>@enderror
    </div>

    <div class="split-meta-row">
        <label class="split-check" style="margin:0">
            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
            <span>Keep me signed in</span>
        </label>
        <a class="split-link" href="{{ route('password.request') }}">Forgot password?</a>
    </div>

    <button type="submit" class="split-btn split-btn-navy">Sign in</button>
</form>

<div class="split-center-note" style="margin-top:20px">
    Citizen accounts are provided by Municipal Hall from the Victoria masterlist. Citizens sign in with their registered email address.
    <a class="split-link" href="{{ route('citizen.activate') }}">Activate account</a><br>
    <span style="display:inline-block;margin-top:6px">
        Municipal Staff? <a class="split-link" href="{{ route('staff.register') }}">Register as Municipal Staff</a>
    </span>
</div>
@endif

@if(session('logged_out'))
<script>
    window.history.pushState(null, '', window.location.href);
    window.addEventListener('popstate', function () {
        window.history.pushState(null, '', window.location.href);
    });
</script>
@endif
@endsection