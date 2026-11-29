@php
    $accountNameParts = collect(preg_split('/\s+/', trim($accountUser->name)))->filter();
    $accountInitials = $accountNameParts->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
@endphp
<details class="account-menu-wrap">
  <summary class="account-menu-btn" aria-label="Open account menu" data-initials="{{ $accountInitials ?: 'U' }}"><span></span><span></span><span></span></summary>
  <div class="account-menu">
    <div class="account-menu-profile">
      <span class="account-avatar" aria-hidden="true">{{ $accountInitials ?: 'U' }}</span>
      <span class="account-menu-identity">
        <strong>{{ $accountUser->name }}</strong>
        <span class="account-role">{{ $accountUser->roleLabel() }}</span>
        <span class="account-email">{{ $accountUser->email ?: $accountUser->mobile }}</span>
      </span>
    </div>
    <nav class="account-menu-links" aria-label="Account">
      <a class="account-menu-link" href="{{ route('account.profile') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-8 9a8 8 0 0 1 16 0"/></svg>
        <span>My Profile</span>
      </a>
      <a class="account-menu-link" href="{{ route('account.settings') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/><circle cx="9" cy="6" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="10" cy="18" r="2"/></svg>
        <span>Account Settings</span>
      </a>
    </nav>
    <label class="account-menu-theme" for="accountThemeToggle">
      <span>Dark Mode</span>
      <span class="account-theme-switch">
        <input id="accountThemeToggle" type="checkbox" data-theme-toggle>
        <span aria-hidden="true"></span>
      </span>
    </label>
    <form method="POST" action="{{ route('logout') }}" class="account-menu-signout">
      @csrf
      <button type="submit">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
        <span>Sign out</span>
      </button>
    </form>
  </div>
</details>
