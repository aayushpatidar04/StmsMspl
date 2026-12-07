<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ setting('company_short') ?: config('stms.short_name') }} Service</title>
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    @include('partials.styles')
</head>
<body>
<nav class="navbar navbar-dark bg-brand px-3">
    <span class="navbar-brand d-flex align-items-center gap-2">
        @if(setting('logo_path'))<img src="{{ asset(setting('logo_path')) }}" alt="logo" style="height:30px" class="bg-white rounded p-1">@endif
        {{ setting('company_name') ?: config('stms.company_name') }}
    </span>
</nav>
<main class="container py-3 py-md-4" style="max-width: @yield('width', '860px')">
    @include('partials.flash')
    @yield('content')
</main>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
@stack('scripts')
</body>
</html>
