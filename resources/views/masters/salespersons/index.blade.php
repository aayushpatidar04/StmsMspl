@extends('layouts.app')
@section('title', 'Sales Team')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h4 class="mb-0">Sales Team Master</h4><a href="{{ route('masters.salespersons.create') }}" class="btn btn-sm btn-brand"><i class="bi bi-plus"></i> Add Salesperson</a></div>
<p class="small text-muted">Salespersons do not log in. They receive ticket updates and scheduled summaries by email.</p>
<div class="card"><div class="table-responsive"><table class="table table-sm table-hover mb-0">
    <thead><tr><th>Code</th><th>Name</th><th>Email</th><th>Mobile</th><th>Branch</th><th>Reporting manager</th><th>Ticket emails</th><th>Summary</th><th>Tickets</th><th>Status</th><th></th></tr></thead>
    <tbody>@foreach($salespersons as $s)
        <tr><td>{{ $s->code }}</td><td>{{ $s->name }}</td><td>{{ $s->email }}</td><td>{{ $s->mobile }}</td><td>{{ $s->branch?->name }}</td><td class="small">{{ $s->reporting_manager_name }} {{ $s->reporting_manager_email }}</td>
            <td>{!! $s->notify_ticket_updates ? '<i class="bi bi-check text-success"></i>' : '—' !!}</td><td>{!! $s->receive_summary ? '<i class="bi bi-check text-success"></i>' : '—' !!}</td>
            <td>{{ $s->tickets_count }}</td><td>{!! $s->is_active ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' !!}</td>
            <td><a href="{{ route('masters.salespersons.edit', $s) }}" class="btn btn-sm btn-outline-primary">Edit</a></td></tr>
    @endforeach</tbody>
</table></div></div>
@endsection
