@extends('layouts.app')
@section('title', 'Pending Service Calls')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h4 class="mb-0">Pending Service Calls</h4>
    <form class="d-flex gap-2 align-items-center">
        <select name="branch_id" class="form-select form-select-sm"><option value="">All branches</option>@foreach($branches as $b)<option value="{{ $b->id }}" @selected(request('branch_id') == $b->id)>{{ $b->name }}</option>@endforeach</select>
        <div class="form-check text-nowrap"><input class="form-check-input" type="checkbox" name="only_pending" value="1" id="op" @checked(request('only_pending'))><label for="op" class="form-check-label small">Status "Pending" only</label></div>
        <button class="btn btn-sm btn-brand">Apply</button>
    </form>
</div>
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ request()->fullUrlWithQuery(['age' => null]) }}" class="btn btn-sm {{ request('age') ? 'btn-outline-secondary' : 'btn-secondary' }}">All ({{ array_sum($ageing) }})</a>
    @foreach($ageing as $k => $n)<a href="{{ request()->fullUrlWithQuery(['age' => $k]) }}" class="btn btn-sm {{ request('age') === $k ? 'btn-secondary' : 'btn-outline-secondary' }}">{{ $k }} <span class="badge bg-light text-dark">{{ $n }}</span></a>@endforeach
</div>
<div class="card"><div class="table-responsive">
<table class="table table-sm table-hover mb-0">
    <thead><tr><th>Ticket</th><th>Customer</th><th>Status</th><th>Engineer</th><th>Pending reason</th><th>Next action</th><th>Responsible</th><th>Expected</th><th>Age (actual)</th></tr></thead>
    <tbody>
    @forelse($tickets as $t)
        @php($pa = $t->openPendingAction)
        <tr class="{{ $pa?->isOverdue() ? 'table-danger' : '' }}">
            <td><a href="{{ route('tickets.show', $t) }}">{{ $t->ticket_no }}</a><div class="small text-muted">{{ $t->branch->code }}</div></td>
            <td>{{ $t->customer_name }}<div class="small text-muted">{{ $t->city }}</div></td>
            <td>{!! \App\Support\TicketStatus::badge($t->status) !!}</td>
            <td class="small">{{ $t->currentAssignment?->engineer?->name ?? '—' }}</td>
            <td class="small">{{ $pa?->reason?->name ?? '—' }}</td>
            <td class="small">{{ $pa?->next_action ?? '—' }}</td>
            <td class="small">{{ $pa?->responsible_person ?? '—' }}</td>
            <td class="small">{{ $pa?->expected_resolution_date?->format('d-M-Y') ?? '—' }}</td>
            <td class="small text-nowrap">{{ fmt_minutes((int) $t->received_at->diffInMinutes(now())) }}</td>
        </tr>
    @empty
        <tr><td colspan="9" class="text-center text-muted py-3">No pending calls.</td></tr>
    @endforelse
    </tbody>
</table></div></div>
@endsection
