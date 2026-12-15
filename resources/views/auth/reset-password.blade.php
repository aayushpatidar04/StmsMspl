@extends('layouts.public')
@section('title', 'Reset Password')
@section('width', '420px')
@section('content')
<div class="card mt-4">
    <div class="card-body p-4">
        <h4 class="mb-1">Reset Password</h4>
        <p class="text-muted small mb-4">Enter your new password.</p>
        @if($errors->any())<div class="alert alert-danger small">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email', $email) }}" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">New Password</label><input type="password" name="password" class="form-control" required autocomplete="new-password"></div>
            <div class="mb-3"><label class="form-label">Confirm Password</label><input type="password" name="password_confirmation" class="form-control" required autocomplete="new-password"></div>
            <button class="btn btn-brand w-100">Reset Password</button>
        </form>
        <p class="text-center mt-3 small"><a href="{{ route('login') }}">Back to login</a></p>
    </div>
</div>
@endsection