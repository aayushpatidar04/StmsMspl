@extends('layouts.app')
@section('title', $title)
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h4 class="mb-0">{{ $title }}</h4>
    <div class="d-flex gap-2 d-print-none">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel"></i> Excel</a>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-sm btn-outline-secondary">CSV</a>
        <button onclick="window.print()" class="btn btn-sm btn-outline-dark"><i class="bi bi-printer"></i> Print / PDF</button>
    </div>
</div>
<form class="card card-body mb-3 d-print-none">
    <div class="row g-2 align-items-end">
        @if(in_array($report, ['daily', 'engineer-daily']))
            <div class="col-6 col-md-2"><label class="form-label small">Date</label><input type="date" name="date" value="{{ $from->toDateString() }}" class="form-control form-control-sm"></div>
        @elseif(! in_array($report, ['pending']))
            <div class="col-6 col-md-2"><label class="form-label small">From</label><input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control form-control-sm"></div>
            <div class="col-6 col-md-2"><label class="form-label small">To</label><input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control form-control-sm"></div>
        @endif
        @if(in_array($report, ['customer-history', 'serial-history']))
            <div class="col-md-3"><label class="form-label small">{{ $report === 'customer-history' ? 'Customer name / phone' : 'Serial no. / make / model' }}</label><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" required></div>
        @endif
        @include('partials.select', ['name' => 'branch_id', 'label' => 'Branch', 'options' => $branches, 'col' => 'col-6 col-md-2'])
        <div class="col-auto"><button class="btn btn-sm btn-brand">Run report</button></div>
    </div>
</form>
<div class="d-none d-print-block mb-2 small">Period: {{ $from->format('d-M-Y') }} to {{ $to->format('d-M-Y') }} · Generated {{ now()->format('d-M-Y h:i A') }}</div>
@if($summary)
    <div class="row g-2 mb-3">@foreach($summary as $k => $v)<div class="col-auto"><div class="card"><div class="card-body py-2 px-3"><div class="small text-muted">{{ $k }}</div><div class="fw-bold">{{ $v }}</div></div></div></div>@endforeach</div>
@endif
<div class="card"><div class="table-responsive">
<table class="table table-sm table-striped mb-0">
    <thead><tr>@foreach($headers as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse($rows as $r)
        <tr>@foreach($r as $i => $cell)<td class="small">@if($i === 0 && is_string($cell) && str_starts_with($cell, config('stms.ticket_prefix').'-'))<a href="{{ route('tickets.index', ['q' => $cell]) }}">{{ $cell }}</a>@else{{ $cell }}@endif</td>@endforeach</tr>
    @empty
        <tr><td colspan="{{ count($headers) }}" class="text-center text-muted py-3">No data for the selected filters.</td></tr>
    @endforelse
    </tbody>
</table></div><div class="card-footer bg-white small">{{ count($rows) }} row(s)</div></div>
@endsection
