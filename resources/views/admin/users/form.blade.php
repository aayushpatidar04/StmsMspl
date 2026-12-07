@extends('layouts.app')
@section('title', 'User')
@section('content')
<h4 class="mb-3">{{ $user->exists ? 'Edit User' : 'Add User' }}</h4>
<form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card card-body">
    @csrf @if($user->exists) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-md-4"><label class="form-label req">Name</label><input name="name" value="{{ old('name', $user->name) }}" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label req">Email (login)</label><input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label req">Role</label><select name="role" class="form-select" required>@foreach(config('stms.roles') as $k => $v)<option value="{{ $k }}" @selected(old('role', $user->role) === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label">Mobile</label><input name="mobile" value="{{ old('mobile', $user->mobile) }}" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">WhatsApp (for escalations)</label><input name="whatsapp" value="{{ old('whatsapp', $user->whatsapp) }}" class="form-control" placeholder="if different from mobile"></div>
        <div class="col-md-4 d-flex align-items-end"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="act" @checked(old('is_active', $user->is_active))><label class="form-check-label" for="act">Active</label></div></div>
        <div class="col-md-4"><label class="form-label {{ $user->exists ? '' : 'req' }}">Password</label><input type="password" name="password" class="form-control" autocomplete="new-password" {{ $user->exists ? '' : 'required' }}><div class="form-text">{{ $user->exists ? 'Leave blank to keep current password. ' : '' }}Min 8 chars, letters and numbers.</div></div>
        <div class="col-md-4"><label class="form-label">Confirm password</label><input type="password" name="password_confirmation" class="form-control" autocomplete="new-password"></div>
        <div class="col-md-4"><label class="form-label">Branch access (coordinators / managers)</label>
            <select name="branches[]" class="form-select" multiple size="4">@foreach($branches as $b)<option value="{{ $b->id }}" @selected(in_array($b->id, old('branches', $user->exists ? $user->branches->pluck('id')->all() : [])))>{{ $b->name }}</option>@endforeach</select></div>
    </div>
    <div class="mt-3"><button class="btn btn-brand">Save</button> <a href="{{ route('admin.users.index') }}" class="btn btn-light">Cancel</a></div>
</form>
@endsection
