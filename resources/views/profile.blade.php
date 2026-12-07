@extends('layouts.app')
@section('title', 'Change password')
@section('content')
<h4 class="mb-3">Change password</h4>
<form method="POST" action="{{ route('profile.password') }}" class="card card-body" style="max-width:420px">
    @csrf @method('PUT')
    <div class="mb-2"><label class="form-label">Current password</label><input type="password" name="current_password" class="form-control" required autocomplete="current-password"></div>
    <div class="mb-2"><label class="form-label">New password</label><input type="password" name="password" class="form-control" required autocomplete="new-password"></div>
    <div class="mb-3"><label class="form-label">Confirm new password</label><input type="password" name="password_confirmation" class="form-control" required autocomplete="new-password"></div>
    <button class="btn btn-brand">Update password</button>
</form>
@endsection
