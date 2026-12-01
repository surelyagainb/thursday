{{-- Shared frame for every SB member (staff) page: sidebar navigation and page content. --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title') – Staff – Municipality of Victoria</title>
<script src="{{ asset('js/theme.js') }}"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/staff.css') }}">
<link rel="stylesheet" href="{{ asset('css/base.css') }}">
<link rel="stylesheet" href="{{ asset('css/legal.css') }}">
<script src="{{ asset('js/ui.js') }}" defer></script>
@stack('head')
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>
@php
    $nav = [
        ['staff.dashboard', 'Dashboard', 'staff.dashboard'],
        ['staff.concerns.index', 'Concerns', 'staff.concerns.*'],
        ['staff.recurring', 'Recurring issues', 'staff.recurring*'],
        ['staff.ordinances.index', 'Ordinances', 'staff.ordinances.*'],
        ['staff.reports', 'Reports', 'staff.reports*'],
    ];
    $u = auth()->user();
@endphp
<div class="app">
  <header class="topbar role-topbar staff-topbar">
    <div class="role-topbar-inner">
      <a class="side-brand role-brand" href="{{ route('staff.dashboard') }}">
        @include('partials.seal')
        <span class="brand-copy">
          <span class="brand-title">Municipality of Victoria</span>
          <span class="brand-sub">ORIENTAL MINDORO, PHILIPPINES</span>
        </span>
      </a>
      <nav class="side-nav role-nav" id="sidebar" aria-label="Staff navigation">
        @foreach($nav as [$route, $label, $pattern])
          <a href="{{ route($route) }}" class="{{ request()->routeIs($pattern) ? 'active' : '' }}">{{ $label }}</a>
        @endforeach
      </nav>
      <div class="role-right-zone">
        @include('partials.notification-menu')
        @include('partials.account-menu', ['accountUser' => $u])
        <button class="menu-btn role-menu-toggle" id="menuBtn" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="sidebar">☰</button>
      </div>
    </div>
  </header>

  <div class="role-utility-bar">
    <h1 class="role-page-title">@yield('title')</h1>
    <div class="topbar-actions">
      @include('partials.notification-menu')
      @include('partials.account-menu', ['accountUser' => $u])
    </div>
  </div>

  <main class="page role-main" id="main-content">
    @if(session('status'))<div class="callout green flash" role="status">{{ session('status') }}</div>@endif
    @if($errors->any() && !request()->routeIs('staff.ordinances.index'))
      <div class="callout amber flash" role="alert"><b>Please check the following</b>
        <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @yield('content')
  </main>
  @include('partials.system-footer')
</div>

@stack('modals')
<script src="{{ asset('js/staff.js') }}"></script>
@stack('scripts')
</body>
</html>