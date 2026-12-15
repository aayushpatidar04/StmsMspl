@extends('layouts.public')
@section('title', 'Forgot Password')
@section('width', '420px')
@section('content')
<div class="card mt-4">
    <div class="card-body p-4">
        <h4 class="mb-1">Forgot Password</h4>
        <p class="text-muted small mb-4">Enter your email and we'll send a reset link.</p>
        @if(session('success'))<div class="alert alert-success small">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger small">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus></div>
            <button class="btn btn-brand w-100">Send Reset Link</button>
        </form>
        <p class="text-center mt-3 small"><a href="{{ route('login') }}">Back to login</a></p>
    </div>
</div>
@endsection