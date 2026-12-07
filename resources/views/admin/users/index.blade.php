@extends('layouts.app')
@section('title', 'Users')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h4 class="mb-0">Users</h4><a href="{{ route('admin.users.create') }}" class="btn btn-sm btn-brand"><i class="bi bi-plus"></i> Add User</a></div>
<p class="small text-muted">Only internal service management staff need logins. Engineers use secure WhatsApp links; Sales Team and customers need no login.</p>
<div class="card"><div class="table-responsive"><table class="table table-sm table-hover mb-0">
    <thead><tr><th>Name</th><th>Email</th><th>Mobile</th><th>Role</th><th>Branch access</th><th>Last login</th><th>Status</th><th></th></tr></thead>
    <tbody>@foreach($users as $u)
        <tr><td>{{ $u->name }}</td><td>{{ $u->email }}</td><td>{{ $u->mobile }}</td><td>{{ $u->role_label }}</td>
            <td class="small">{{ $u->isCompanyWide() ? 'All branches' : ($u->branches->pluck('code')->implode(', ') ?: '—') }}</td>
            <td class="small">{{ fmt_dt($u->last_login_at) }}</td>
            <td>{!! $u->is_active ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' !!}</td>
            <td><a href="{{ route('admin.users.edit', $u) }}" class="btn btn-sm btn-outline-primary">Edit</a></td></tr>
    @endforeach</tbody>
</table></div></div>
@endsection
