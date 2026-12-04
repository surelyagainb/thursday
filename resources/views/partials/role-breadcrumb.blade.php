@php
    $breadcrumbHomeRoute = $user?->homeRoute() ?? 'home';
    $breadcrumbPage = trim($__env->yieldContent('crumb'));
    if ($breadcrumbPage === '') {
        $breadcrumbPage = trim($__env->yieldContent('heading'));
    }
    if ($breadcrumbPage === '') {
        $breadcrumbPage = trim($__env->yieldContent('title'));
    }
    if ($breadcrumbPage === '') {
        $breadcrumbPage = 'Dashboard';
    }
@endphp
<nav class="role-breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route($breadcrumbHomeRoute) }}">Municipality of Victoria</a>
    <span aria-hidden="true">/</span>
    <span class="role-breadcrumb-current" aria-current="page">{{ $breadcrumbPage }}</span>
</nav>
