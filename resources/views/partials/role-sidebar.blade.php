@php
    $menuItems = [];

    if (! $user) {
        $menuItems = [
            ['label' => 'Overview', 'route' => 'home', 'pattern' => 'home', 'icon' => 'dashboard'],
            ['label' => 'Ordinances', 'route' => 'concerns.ordinances', 'pattern' => 'concerns.ordinances', 'icon' => 'ordinances'],
            ['label' => 'Track Concerns', 'route' => 'guest.track', 'pattern' => 'guest.track', 'icon' => 'concerns'],
        ];
    } else {
        switch ($user->role) {
            case 'citizen':
                $menuItems = [
                    ['label' => 'My concerns', 'route' => 'citizen.dashboard', 'pattern' => 'citizen.dashboard', 'icon' => 'dashboard'],
                    ['label' => 'Submit a concern', 'route' => 'concerns.create', 'pattern' => 'concerns.create', 'icon' => 'submit'],
                    ['label' => 'Ordinances', 'route' => 'concerns.ordinances', 'pattern' => 'concerns.ordinance*', 'icon' => 'ordinances'],
                    ['label' => 'Track a concern', 'route' => 'concerns.status', 'pattern' => 'concerns.status*', 'icon' => 'concerns'],
                ];
                break;
            case 'sb_member':
                if ($user->isEnvironmentCommitteeMember()) {
                    $menuItems = [
                        ['label' => 'Dashboard', 'route' => 'staff.dashboard', 'pattern' => 'staff.dashboard', 'icon' => 'dashboard'],
                        ['label' => 'Assigned Concerns', 'route' => 'staff.concerns.index', 'pattern' => 'staff.concerns.*', 'icon' => 'concerns'],
                        ['label' => 'Environmental Ordinances', 'route' => 'staff.ordinances.index', 'pattern' => 'staff.ordinances.*', 'icon' => 'ordinances'],
                        ['label' => 'Action Reports', 'route' => 'staff.reports', 'pattern' => 'staff.reports*', 'icon' => 'reports'],
                    ];
                } else {
                    $menuItems = [
                        ['label' => 'Dashboard', 'route' => 'staff.dashboard', 'pattern' => 'staff.dashboard', 'icon' => 'dashboard'],
                        ['label' => 'Assigned Concerns', 'route' => 'staff.concerns.index', 'pattern' => 'staff.concerns.*', 'icon' => 'concerns'],
                        ['label' => 'Recurring & Memos', 'route' => 'staff.recurring', 'pattern' => 'staff.recurring*', 'icon' => 'recurring'],
                        ['label' => 'Action Reports', 'route' => 'staff.reports', 'pattern' => 'staff.reports*', 'icon' => 'reports'],
                        ['label' => 'Ordinances', 'route' => 'staff.ordinances.index', 'pattern' => 'staff.ordinances.*', 'icon' => 'ordinances'],
                    ];
                }
                break;
            case 'admin':
                $menuItems = [
                    ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'icon' => 'dashboard'],
                    ['label' => 'Audit trail / History', 'route' => 'admin.audit.index', 'pattern' => 'admin.audit.*', 'icon' => 'audit'],
                    ['label' => 'Accounts & Moderation', 'route' => 'admin.members.index', 'pattern' => 'admin.members.*', 'icon' => 'users'],
                    ['label' => 'Barangay', 'route' => 'admin.barangays.index', 'pattern' => 'admin.barangays.*', 'icon' => 'barangay'],
                    ['label' => 'Violations Archive', 'route' => 'admin.violations.index', 'pattern' => 'admin.violations.*', 'icon' => 'archive'],
                ];
                break;
        }
    }
@endphp

<aside class="role-sidebar" id="roleSidebar" aria-label="Main sidebar">
    <a class="role-sidebar-brand" href="{{ route($user?->homeRoute() ?? 'home') }}" aria-label="Municipality of Victoria home">
        @include('partials.seal')
        <span class="role-sidebar-brand-copy">
            <span class="role-sidebar-brand-title">Municipality of Victoria</span>
            <span class="role-sidebar-brand-subtitle">{{ $user ? 'ORIENTAL MINDORO, PHILIPPINES' : 'CITIZEN PORTAL · ORIENTAL MINDORO' }}</span>
        </span>
    </a>

    <button class="role-sidebar-collapse" id="roleSidebarCollapse" type="button" aria-label="Collapse sidebar" aria-expanded="true">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m14.5 5-7 7 7 7"/></svg>
    </button>

    <nav class="role-sidebar-nav" aria-label="Main navigation">
        @foreach($menuItems as $item)
            @php($active = request()->routeIs($item['pattern']))
            <a class="role-sidebar-link{{ $active ? ' active' : '' }}"
               href="{{ route($item['route']) }}"
               data-sidebar-tooltip="{{ $item['label'] }}"
               data-bs-toggle="tooltip"
               data-bs-placement="right"
               aria-label="{{ $item['label'] }}"
               @if($active) aria-current="page" @endif>
                <span class="role-sidebar-icon">@include('partials.role-sidebar-icon', ['icon' => $item['icon']])</span>
                <span class="role-sidebar-label">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

</aside>

<button class="role-sidebar-backdrop" type="button" data-sidebar-backdrop aria-label="Close navigation" tabindex="-1" hidden></button>
