@php
    $accountNameParts = collect(preg_split('/\s+/', trim($accountUser->name)))->filter();
    $accountInitials = $accountNameParts->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
@endphp
@if(!empty($mobileSidebar))
  <div class="mobile-account-footer">
    @include('partials.account-menu-content')
  </div>
@else
  <details class="account-menu-wrap {{ $accountMenuClass ?? '' }}">
    <summary class="account-menu-btn" aria-label="Open account menu" data-initials="{{ $accountInitials ?: 'U' }}"><span></span><span></span><span></span></summary>
    <div class="account-menu">
      @include('partials.account-menu-content')
    </div>
  </details>
@endif
