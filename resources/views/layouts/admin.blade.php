{{-- Shared frame for every admin page: sidebar navigation and page content. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Administration') · Municipality of Victoria</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="{{ asset('js/theme.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ asset('css/legal.css') }}">
    <script src="{{ asset('js/ui.js') }}" defer></script>
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>
@php($u = auth()->user())
<div class="shell">
    <header class="topbar role-topbar">
        <div class="role-topbar-inner">
            <a class="side-brand role-brand" href="{{ route('admin.dashboard') }}">
                @include('partials.seal')
                <span class="brand-copy">
                    <span class="brand-title">Municipality of Victoria</span>
                    <span class="brand-sub">ORIENTAL MINDORO, PHILIPPINES</span>
                </span>
            </a>

            <nav class="nav role-nav" id="adminSidebar" aria-label="Admin navigation">
                @if($u->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
                @endif
                @if($u->isAdmin())
                    <a href="{{ route('admin.audit.index') }}" class="nav-link {{ request()->routeIs('admin.audit.*') ? 'active' : '' }}">Audit trail / History</a>
                @endif
                @if($u->isAdmin())
                    <a href="{{ route('admin.members.index') }}" class="nav-link {{ request()->routeIs('admin.members.*') ? 'active' : '' }}">Accounts</a>
                    <a href="{{ route('admin.barangays.index') }}" class="nav-link {{ request()->routeIs('admin.barangays.*') ? 'active' : '' }}">Barangay</a>
                @endif
            </nav>
            <div class="role-right-zone">
                @include('partials.notification-menu')
                @include('partials.account-menu', ['accountUser' => $u])
                <button class="mobile-menu-btn role-menu-toggle" id="adminMenuBtn" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="adminSidebar">☰</button>
            </div>
        </div>
    </header>

    <div class="role-utility-bar admin-utility-bar">
        <h1 class="role-page-title">@yield('heading')</h1>
        <div class="topbar-actions">
            @include('partials.notification-menu')
            @include('partials.account-menu', ['accountUser' => $u])
        </div>
    </div>

    <main class="main role-main admin-main" id="main-content">
        <div class="card-head"><div class="crumbs">Workspace &nbsp;/&nbsp; @yield('heading')</div></div>
        <h1>@yield('heading')</h1>
        @if(trim($__env->yieldContent('lead')) !== '')
            <p class="lead">@yield('lead')</p>
        @endif

        @if(session('status'))
            <div class="flash ok" role="status">{{ session('status') }}</div>
        @endif
        @if($errors->has('members'))
            <div class="flash err" role="alert">{{ $errors->first('members') }}</div>
        @endif

        @yield('content')
    </main>
    @include('partials.system-footer')
</div>
@stack('scripts')
<script>
(function(){
 const button=document.getElementById("adminMenuBtn"),drawer=document.getElementById("adminSidebar");
 if(!button||!drawer)return;
 let previous=null;
 function close(){drawer.classList.remove("open");button.setAttribute("aria-expanded","false");previous?.focus();}
 button.addEventListener("click",()=>{
  if(drawer.classList.contains("open")){close();return;}
  previous=document.activeElement;drawer.classList.add("open");button.setAttribute("aria-expanded","true");drawer.querySelector("a,button")?.focus();
 });
 document.addEventListener("keydown",event=>{
  if(event.key==="Escape"&&drawer.classList.contains("open"))close();
 });
})();

</script>


</body>
</html>