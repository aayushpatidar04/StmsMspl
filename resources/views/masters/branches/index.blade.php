@extends('layouts.app')
@section('title', 'Branches')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h4 class="mb-0">Branch Master</h4><a href="{{ route('masters.branches.create') }}" class="btn btn-sm btn-brand"><i class="bi bi-plus"></i> Add Branch</a></div>
<div class="card"><div class="table-responsive"><table class="table table-sm table-hover mb-0">
    <thead><tr><th>Code</th><th>Name</th><th>Coordinator</th><th>Manager</th><th>Head</th><th>Director</th><th>Engineers</th><th>Status</th><th></th></tr></thead>
    <tbody>@foreach($branches as $b)
        <tr><td>{{ $b->code }}</td><td>{{ $b->name }}</td><td>{{ $b->coordinator?->name }}</td><td>{{ $b->manager?->name }}</td><td>{{ $b->head?->name }}</td><td>{{ $b->director?->name }}</td>
            <td>{{ $b->engineers_count }}</td><td>{!! $b->is_active ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' !!}</td>
            <td><a href="{{ route('masters.branches.edit', $b) }}" class="btn btn-sm btn-outline-primary">Edit</a></td></tr>
    @endforeach</tbody>
</table></div></div>
@endsection
