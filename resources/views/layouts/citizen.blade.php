<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') – Municipality of Victoria</title>
<script src="{{ asset('js/theme.js') }}"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/citizen.css') }}">
<link rel="stylesheet" href="{{ asset('css/base.css') }}">
<link rel="stylesheet" href="{{ asset('css/legal.css') }}">
@stack('head')
<script src="{{ asset('js/ui.js') }}" defer></script>
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>
@php($u = auth()->user())
<div class="shell">
  <header class="topbar role-topbar">
    <div class="role-topbar-inner">
      <a class="side-brand role-brand" href="{{ route('citizen.dashboard') }}">
        @include('partials.seal')
        <span class="brand-copy">
          <span class="brand-title">Municipality of Victoria</span>
          <span class="brand-sub">ORIENTAL MINDORO, PHILIPPINES</span>
        </span>
      </a>

      <nav class="nav role-nav citizen-mobile-drawer" id="citizenSidebar" aria-label="Citizen navigation">
        <div class="role-nav-links">
          <a class="nav-link {{ request()->routeIs('citizen.dashboard') ? 'active' : '' }}" href="{{ route('citizen.dashboard') }}"><span class="desktop-nav-label">My concerns</span><span class="mobile-nav-label">Dashboard</span></a>
          <a class="nav-link {{ request()->routeIs('concerns.create', 'concerns.review') ? 'active' : '' }}" href="{{ route('concerns.create') }}">Submit a concern</a>
          <a class="nav-link {{ request()->routeIs('concerns.ordinance*') ? 'active' : '' }}" href="{{ route('concerns.ordinances') }}">Ordinances</a>
          <a class="nav-link {{ request()->routeIs('concerns.status*') ? 'active' : '' }}" href="{{ route('concerns.status') }}">Track a concern</a>
        </div>
        @include('partials.account-menu', ['accountUser' => $u, 'mobileSidebar' => true])
      </nav>

      <div class="role-right-zone">
        @include('partials.notification-menu')
        @include('partials.account-menu', ['accountUser' => $u])
        <button class="mobile-menu-btn role-menu-toggle" id="citizenMenuBtn" type="button" aria-expanded="false" aria-controls="citizenSidebar" aria-label="Open navigation">☰</button>
      </div>
    </div>
  </header>

  @auth
  <div class="role-utility-bar">
    <h1 class="role-page-title">@yield('title')</h1>
    <div class="topbar-actions">
      @include('partials.notification-menu')
      @include('partials.account-menu', ['accountUser' => $u, 'accountMenuClass' => 'mobile-account-menu-hidden'])
    </div>
  </div>
  @endauth

  <div class="main-wrap">
    <main class="main role-main" id="main-content">
      <div class="role-main-inner @yield('main-container-class')">
        @yield('content')
      </div>
    </main>
  </div>
  @include('partials.system-footer', ['footerClass' => 'citizen-system-footer'])
</div>
@stack('scripts')
<script>
(function(){
 const button=document.getElementById("citizenMenuBtn");
 const drawer=document.getElementById("citizenSidebar");
 if(!button||!drawer)return;
 let previous=null;
 function openDrawer(){
  previous=document.activeElement;
  drawer.classList.add("open");
  button.setAttribute("aria-expanded","true");
  drawer.querySelector("a,button")?.focus();
 }
 function closeDrawer(){
  drawer.classList.remove("open");
  button.setAttribute("aria-expanded","false");
  previous?.focus();
 }
 button.addEventListener("click",()=>drawer.classList.contains("open")?closeDrawer():openDrawer());
 document.addEventListener("keydown",event=>{
  if(event.key==="Escape"&&drawer.classList.contains("open"))closeDrawer();
  if(event.key==="Tab"&&drawer.classList.contains("open")){
   const items=[...drawer.querySelectorAll("a,button,input")].filter(el=>!el.disabled);
   if(!items.length)return;
   const first=items[0],last=items[items.length-1];
   if(event.shiftKey&&document.activeElement===first){event.preventDefault();last.focus();}
   else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first.focus();}
  }
 });
})();
</script>
</body>
</html>