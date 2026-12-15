<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ setting('company_short') ?: config('stms.short_name') }} STMS</title>
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    @include('partials.styles')
    @stack('head')
</head>
<body class="app">
@php $u = auth()->user(); @endphp
<nav class="navbar navbar-dark bg-brand sticky-top px-3 d-print-none">
    <button class="btn btn-link text-white d-lg-none p-0 me-2" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-label="Menu"><i class="bi bi-list fs-3"></i></button>
    <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('dashboard') }}">
        @if(setting('logo_path'))<img src="{{ asset(setting('logo_path')) }}" alt="logo" style="height:30px" class="bg-white rounded p-1">@endif
        <span>{{ setting('company_short') ?: config('stms.short_name') }} <small class="fw-light">Service Tickets</small></span>
    </a>
    <div class="ms-auto d-flex align-items-center gap-3">
        <form action="{{ route('tickets.index') }}" class="d-none d-md-block"><input name="q" class="form-control form-control-sm" placeholder="Ticket / customer / phone / serial" value="{{ request('q') }}"></form>
        <a href="{{ route('alerts.index') }}" class="text-white position-relative" title="Notifications">
            <i class="bi bi-bell fs-5"></i>
            @if($unreadAlerts)<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $unreadAlerts }}</span>@endif
        </a>
        <div class="dropdown">
            <a class="text-white dropdown-toggle text-decoration-none" href="#" data-bs-toggle="dropdown">{{ $u->name }}</a>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><span class="dropdown-item-text small text-muted">{{ $u->role_label }}</span></li>
                <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-key"></i> Change password</a></li>
                <li><form method="POST" action="{{ route('logout') }}">@csrf<button class="dropdown-item"><i class="bi bi-box-arrow-right"></i> Logout</button></form></li>
            </ul>
        </div>
    </div>
</nav>
<div class="d-flex">
    <aside class="offcanvas-lg offcanvas-start sidebar d-print-none" id="sidebar" tabindex="-1">
        <div class="offcanvas-body p-0 d-block" style="min-width: 200px;">
            <nav class="nav flex-column py-2">
                @php
                $nav = [
                    ['dashboard', 'Dashboard', 'bi-speedometer2', 'dashboard.view', 'dashboard'],
                    ['tickets.create', 'New Service Ticket', 'bi-plus-circle', 'tickets.create', 'tickets.create'],
                    ['tickets.index', 'All Service Tickets', 'bi-ticket-detailed', 'tickets.view', 'tickets.index'],
                    ['assignments.index', 'Engineer Assignment', 'bi-person-gear', 'tickets.assign', 'assignments.*'],
                    ['pending.index', 'Pending Service Calls', 'bi-hourglass-split', 'tickets.view', 'pending.*'],
                    ['escalations.index', 'Escalations', 'bi-exclamation-octagon', 'escalations.view', 'escalations.*'],
                    ['fsr.index', 'Field Service Reports', 'bi-file-earmark-text', 'tickets.view', 'fsr.*'],
                    ['reports.index', 'MIS and Reports', 'bi-bar-chart', 'reports.view', 'reports.*'],
                ];
                @endphp
                @foreach($nav as [$route, $label, $icon, $ability, $pattern])
                    @can($ability)
                        <a class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}" href="{{ route($route) }}"><i class="bi {{ $icon }}"></i> {{ $label }}</a>
                    @endcan
                @endforeach
                @can('masters.manage')
                    <div class="nav-section">Masters</div>
                    <a class="nav-link {{ request()->routeIs('masters.branches.*') ? 'active' : '' }}" href="{{ route('masters.branches.index') }}"><i class="bi bi-building"></i> Branches</a>
                    <a class="nav-link {{ request()->routeIs('masters.engineers.*') ? 'active' : '' }}" href="{{ route('masters.engineers.index') }}"><i class="bi bi-person-badge"></i> Engineers</a>
                    <a class="nav-link {{ request()->routeIs('masters.salespersons.*') ? 'active' : '' }}" href="{{ route('masters.salespersons.index') }}"><i class="bi bi-briefcase"></i> Sales Team</a>
                    <a class="nav-link {{ request()->routeIs('masters.holidays.*') ? 'active' : '' }}" href="{{ route('masters.holidays.index') }}"><i class="bi bi-calendar-x"></i> Holiday Calendar</a>
                    <a class="nav-link {{ request()->routeIs('masters.lookups.*') ? 'active' : '' }}" href="{{ route('masters.lookups.index', 'category') }}"><i class="bi bi-list-ul"></i> Configuration Lists</a>
                    <a class="nav-link {{ request()->routeIs('masters.sla.*') ? 'active' : '' }}" href="{{ route('masters.sla.index') }}"><i class="bi bi-stopwatch"></i> SLA Configuration</a>
                @endcan
                @can('admin.manage')
                    <div class="nav-section">Administration</div>
                    <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}"><i class="bi bi-people"></i> Users</a>
                    <a class="nav-link {{ request()->routeIs('admin.permissions.*') ? 'active' : '' }}" href="{{ route('admin.permissions.edit') }}"><i class="bi bi-shield-lock"></i> Permissions</a>
                    <a class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.edit') }}"><i class="bi bi-gear"></i> Settings</a>
                    <a class="nav-link {{ request()->routeIs('admin.templates.*') ? 'active' : '' }}" href="{{ route('admin.templates.index') }}"><i class="bi bi-envelope-paper"></i> Notification Templates</a>
                    <a class="nav-link {{ request()->routeIs('admin.schedules.*') ? 'active' : '' }}" href="{{ route('admin.schedules.index') }}"><i class="bi bi-send"></i> Sales Email Schedules</a>
                    <a class="nav-link {{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}" href="{{ route('admin.notifications.index') }}"><i class="bi bi-chat-dots"></i> Notification Log</a>
                    <a class="nav-link {{ request()->routeIs('admin.logs.*') ? 'active' : '' }}" href="{{ route('admin.logs.index', 'audit') }}"><i class="bi bi-journal-text"></i> Audit &amp; Logs</a>
                    <a class="nav-link {{ request()->routeIs('admin.backups.*') ? 'active' : '' }}" href="{{ route('admin.backups.index') }}"><i class="bi bi-hdd"></i> Backups</a>
                @endcan
            </nav>
        </div>
    </aside>
    <main class="flex-grow-1 p-3 p-md-4 main-content">
        @include('partials.flash')
        @yield('content')
    </main>
</div>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script>
    // Confirm destructive or important actions
    document.addEventListener('submit', e => {
        const msg = e.target.dataset.confirm;
        if (msg && !confirm(msg)) e.preventDefault();
    });
</script>
@stack('scripts')
</body>
</html>
