@extends('layouts.public')
@section('title', 'Login')
@section('width', '420px')
@section('content')
<div class="card mt-4">
    <div class="card-body p-4">
        <h4 class="mb-1">Service Ticket Management</h4>
        <p class="text-muted small mb-4">Staff login</p>
        <form method="POST" action="{{ url('/login') }}">
            @csrf
            <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus autocomplete="username"></div>
            <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required autocomplete="current-password"></div>
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="remember" id="remember"><label class="form-check-label" for="remember">Remember me</label></div>
            <button class="btn btn-brand w-100">Login</button>
        </form>
        <p class="text-center mt-2 small"><a href="{{ route('password.request') }}">Forgot password?</a></p>
    </div>
</div>
<p class="text-center mt-3 small"><a href="{{ route('request.create') }}">Register a service request without login →</a></p>
@endsection
