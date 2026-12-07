@extends('layouts.app')
@section('title', 'SLA Configuration')
@section('content')
<h4 class="mb-3">SLA Configuration</h4>
<p class="small text-muted">Targets are in official working hours from the request receipt time. Leave priority / category / coverage blank to apply to all; the most specific matching rule is used. SLA due times are shown on each ticket; detailed SLA compliance reporting is part of Phase 2.</p>
<form method="POST" action="{{ route('masters.sla.store') }}" class="card card-body mb-3">@csrf
    <div class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label small">Metric</label><select name="metric" class="form-select form-select-sm">@foreach(\App\Models\SlaConfig::METRICS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small">Priority</label><select name="priority_id" class="form-select form-select-sm"><option value="">Any</option>@foreach($priorities as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small">Category</label><select name="category_id" class="form-select form-select-sm"><option value="">Any</option>@foreach($categories as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small">Coverage</label><select name="coverage_id" class="form-select form-select-sm"><option value="">Any</option>@foreach($coverages as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small">Working hours</label><input type="number" step="0.25" name="working_hours" class="form-control form-control-sm" required></div>
        <div class="col-md-1"><button class="btn btn-sm btn-brand w-100">Add</button></div>
    </div>
</form>
<div class="card"><table class="table table-sm mb-0">
    <thead><tr><th>Metric</th><th>Priority</th><th>Category</th><th>Coverage</th><th>Target (working hrs)</th><th></th></tr></thead>
    <tbody>@forelse($rows as $r)
        <tr><td>{{ \App\Models\SlaConfig::METRICS[$r->metric] }}</td><td>{{ $r->priority?->name ?? 'Any' }}</td><td>{{ $r->category?->name ?? 'Any' }}</td><td>{{ $r->coverage?->name ?? 'Any' }}</td><td>{{ $r->working_hours }}</td>
            <td><form method="POST" action="{{ route('masters.sla.destroy', $r) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger">Remove</button></form></td></tr>
    @empty <tr><td colspan="6" class="text-muted text-center">No SLA targets configured.</td></tr> @endforelse</tbody>
</table></div>
@endsection
