@extends('layouts.app')
@section('title', 'Engineers')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2"><h4 class="mb-0">Engineer Master</h4>
    <div class="d-flex gap-2">
        <form><select name="branch_id" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">All branches</option>@foreach($branches as $b)<option value="{{ $b->id }}" @selected(request('branch_id') == $b->id)>{{ $b->name }}</option>@endforeach</select></form>
        <a href="{{ route('masters.engineers.create') }}" class="btn btn-sm btn-brand text-nowrap"><i class="bi bi-plus"></i> Add Engineer</a>
    </div>
</div>
<div class="card"><div class="table-responsive"><table class="table table-sm table-hover mb-0">
    <thead><tr><th>Code</th><th>Name</th><th>Mobile</th><th>WhatsApp</th><th>Branch</th><th>Reporting manager</th><th>Skills</th><th>Availability</th><th>Open calls</th><th>Status</th><th></th></tr></thead>
    <tbody>@foreach($engineers as $e)
        <tr><td>{{ $e->code }}</td><td>{{ $e->name }}</td><td>{{ $e->mobile }}</td><td>{{ $e->whatsapp ?: '(mobile)' }}</td><td>{{ $e->branch->name }}</td><td>{{ $e->reportingManager?->name }}</td><td class="small">{{ $e->skills }}</td>
            <td>{{ \App\Models\Engineer::AVAILABILITY[$e->availability] }}</td><td>{{ $e->open_assignments_count }}</td>
            <td>{!! $e->is_active ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' !!}</td>
            <td><a href="{{ route('masters.engineers.edit', $e) }}" class="btn btn-sm btn-outline-primary">Edit</a></td></tr>
    @endforeach</tbody>
</table></div></div>
@endsection
