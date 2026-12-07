@extends('layouts.app')
@section('title', 'Holiday Calendar')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h4 class="mb-0">Holiday Calendar {{ $year }}</h4>
    <div><a href="?year={{ $year - 1 }}" class="btn btn-sm btn-light">‹ {{ $year - 1 }}</a> <a href="?year={{ $year + 1 }}" class="btn btn-sm btn-light">{{ $year + 1 }} ›</a></div></div>
<form method="POST" action="{{ route('masters.holidays.store') }}" class="card card-body mb-3">@csrf
    <div class="row g-2 align-items-end">
        <div class="col-md-2"><label class="form-label small req">Date</label><input type="date" name="date" class="form-control form-control-sm" required></div>
        <div class="col-md-3"><label class="form-label small req">Name</label><input name="name" class="form-control form-control-sm" required placeholder="e.g. Diwali"></div>
        <div class="col-md-2"><label class="form-label small">Applies to</label><select name="branch_id" class="form-select form-select-sm"><option value="">All branches (company)</option>@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small">Type</label><select name="type" class="form-select form-select-sm">@foreach(\App\Models\Holiday::TYPES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
        <div class="col-md-1"><label class="form-label small">Start</label><input type="time" name="start_time" class="form-control form-control-sm"></div>
        <div class="col-md-1"><label class="form-label small">End</label><input type="time" name="end_time" class="form-control form-control-sm"></div>
        <div class="col-md-1"><button class="btn btn-sm btn-brand w-100">Add</button></div>
    </div>
    <div class="form-text">Start / end time are required for half days and special working days. Branch-specific entries override company-wide entries for that date.</div>
</form>
<div class="card"><table class="table table-sm mb-0">
    <thead><tr><th>Date</th><th>Day</th><th>Name</th><th>Applies to</th><th>Type</th><th>Hours</th><th></th></tr></thead>
    <tbody>@forelse($holidays as $h)
        <tr><td>{{ $h->date->format('d-M-Y') }}</td><td>{{ $h->date->format('l') }}</td><td>{{ $h->name }}</td><td>{{ $h->branch?->name ?? 'All branches' }}</td><td>{{ \App\Models\Holiday::TYPES[$h->type] }}</td>
            <td>{{ $h->start_time ? substr($h->start_time, 0, 5).' – '.substr($h->end_time, 0, 5) : '—' }}</td>
            <td><form method="POST" action="{{ route('masters.holidays.destroy', $h) }}" data-confirm="Remove this entry?">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger">Remove</button></form></td></tr>
    @empty <tr><td colspan="7" class="text-muted text-center">No entries for {{ $year }}.</td></tr> @endforelse</tbody>
</table></div>
@endsection
