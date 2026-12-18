@extends('layouts.app')
@section('title', 'Service Tickets')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h4 class="mb-0">Service Tickets @if($cardLabel)<small class="text-muted">· {{ $cardLabel }}</small>@endif</h4>
    <div class="d-flex gap-2">
        <a href="{{ route('tickets.export', request()->query()) }}" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel"></i> Excel</a>
        <a href="{{ route('tickets.export', request()->query() + ['format' => 'csv']) }}" class="btn btn-sm btn-outline-secondary">CSV</a>
        @can('tickets.create')<a href="{{ route('tickets.create') }}" class="btn btn-sm btn-brand"><i class="bi bi-plus"></i> New Ticket</a>@endcan
    </div>
</div>

<form class="card card-body mb-3">
    <input type="hidden" name="card" value="{{ request('card') }}">
    <div class="row g-2">
        <div class="col-md-3"><label class="form-label small">Search</label><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Ticket, customer, phone, serial, model"></div>
        <div class="col-6 col-md-2"><label class="form-label small">Received from</label><input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm"></div>
        <div class="col-6 col-md-2"><label class="form-label small">to</label><input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm"></div>
        @include('partials.select', ['name' => 'branch_id', 'label' => 'Branch', 'options' => $branches, 'col' => 'col-6 col-md-2'])
        <div class="col-6 col-md-3"><label class="form-label small">Status</label>
            <select name="status" class="form-select form-select-sm"><option value="">All</option>
                @foreach(\App\Support\TicketStatus::options() as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
            </select></div>
        @include('partials.select', ['name' => 'engineer_id', 'label' => 'Engineer', 'options' => $engineers, 'col' => 'col-6 col-md-2'])
        @include('partials.select', ['name' => 'category_id', 'label' => 'Category', 'options' => $categories, 'col' => 'col-6 col-md-2'])
        @include('partials.select', ['name' => 'priority_id', 'label' => 'Priority', 'options' => $priorities, 'col' => 'col-6 col-md-2'])
        @include('partials.select', ['name' => 'salesperson_id', 'label' => 'Salesperson', 'options' => $salespersons, 'col' => 'col-6 col-md-2'])
        <div class="col-md-4 d-flex align-items-end gap-1"><button class="btn btn-sm btn-brand">Filter</button><a href="{{ route('tickets.index') }}" class="btn btn-sm btn-light">Clear</a></div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0">
            <thead><tr>
                @php
                    $sortLink = function ($f, $l) {
                        $dir = request('sort') === $f && request('dir') === 'asc' ? 'desc' : 'asc';
                        return '<a class="text-reset text-decoration-none" href="'.e(request()->fullUrlWithQuery(['sort' => $f, 'dir' => $dir])).'">'.$l.'</a>';
                    };
                @endphp
                <th>{!! $sortLink('ticket_no', 'Ticket') !!}</th><th>{!! $sortLink('customer_name', 'Customer') !!}</th><th>Product</th><th>Complaint</th>
                <th>Priority</th><th>Engineer</th><th>{!! $sortLink('received_at', 'Received') !!}</th><th>{!! $sortLink('status', 'Status') !!}</th>
            </tr></thead>
            <tbody>
            @forelse($tickets as $t)
                <tr>
                    <td><a href="{{ route('tickets.show', $t) }}" class="fw-semibold">{{ $t->ticket_no }}</a><div class="small text-muted">{{ $t->branch->code }} · {{ $t->category?->name }}</div></td>
                    <td>{{ $t->customer_name }}<div class="small text-muted">{{ $t->city }} · {{ $t->contact_number }}</div></td>
                    <td class="small">{{ $t->productSummary() }}@if($t->serialSummary())<div class="text-muted">S/N {{ $t->serialSummary() }}</div>@endif</td>
                    <td class="small" style="max-width:260px">{{ \Illuminate\Support\Str::limit($t->problem_description, 70) }}</td>
                    <td><span class="badge bg-{{ $t->priority?->color ?: 'secondary' }}">{{ $t->priority?->name }}</span></td>
                    <td class="small">{{ $t->currentAssignment?->engineer?->name ?? '—' }}</td>
                    <td class="small text-nowrap">{{ fmt_dt($t->received_at) }}</td>
                    <td>{!! \App\Support\TicketStatus::badge($t->status) !!}@if($t->escalation_level > 1) <span class="badge bg-danger" title="Escalated">L{{ $t->escalation_level }}</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No tickets found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center small">
        <span>{{ $tickets->total() }} ticket(s)</span>{{ $tickets->links() }}
    </div>
</div>
@endsection
