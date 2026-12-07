@extends('layouts.app')
@section('title', 'Escalations')
@section('content')
<h4 class="mb-3">Escalation Monitor</h4>
<div class="row g-2 mb-3">
    @foreach([['Unacknowledged', $unack->count(), 'danger'], ['Approaching escalation (30 min)', $approaching, 'warning'], ['Level 1 pending', $levels[1], 'secondary'], ['Level 2 escalated', $levels[2], 'orange'], ['Level 3 escalated', $levels[3], 'danger'], ['Level 4 escalated', $levels[4], 'dark']] as [$l, $n, $c])
        <div class="col-6 col-md-2"><div class="card stat-card border-{{ $c }}-s"><div class="card-body py-2"><div class="small text-muted">{{ $l }}</div><div class="num">{{ $n }}</div></div></div></div>
    @endforeach
</div>
<p class="small text-muted">Escalation is measured in <strong>accumulated official working hours</strong> from the original request receipt time (holidays and non-working hours excluded). Actual elapsed time is shown separately.</p>
<div class="card mb-4"><div class="table-responsive">
<table class="table table-sm table-hover mb-0">
    <thead><tr><th>Ticket</th><th>Customer</th><th>Received</th><th>Actual elapsed</th><th>Working hours</th><th>Level</th><th>Next escalation</th><th>Responsible</th><th>Notification delivery</th></tr></thead>
    <tbody>
    @forelse($unack as [$t, $s])
        <tr class="{{ $s['approaching'] ? 'table-warning' : '' }}">
            <td><a href="{{ route('tickets.show', $t) }}">{{ $t->ticket_no }}</a><div class="small text-muted">{{ $t->branch->code }}</div></td>
            <td>{{ $t->customer_name }}<div class="small text-muted">{{ $t->city }}</div></td>
            <td class="small">{{ fmt_dt($t->received_at) }}</td>
            <td>{{ fmt_minutes($s['elapsed_minutes']) }}</td>
            <td class="fw-semibold">{{ fmt_minutes($s['working_minutes']) }}</td>
            <td><span class="badge {{ $t->escalation_level > 1 ? 'bg-danger' : 'bg-secondary' }}">L{{ $t->escalation_level }}</span></td>
            <td class="small">{{ $s['next_at'] ? 'L'.$s['next_level'].' · '.fmt_dt($s['next_at']) : 'Max level reached' }}</td>
            <td class="small">{{ $s['responsible'] }}</td>
            <td class="small">@forelse($s['delivery'] as $st => $c)<span class="badge bg-{{ ['sent'=>'success','failed'=>'danger'][$st] ?? 'warning' }}">{{ $st }}: {{ $c }}</span> @empty — @endforelse</td>
        </tr>
    @empty
        <tr><td colspan="9" class="text-center text-muted py-3">All service requests are acknowledged.</td></tr>
    @endforelse
    </tbody>
</table></div></div>

<h5>Escalation history</h5>
<div class="card"><div class="table-responsive">
<table class="table table-sm mb-0">
    <thead><tr><th>When</th><th>Ticket</th><th>Level</th><th>Elapsed</th><th>Working</th><th>Notified</th><th>Current status</th></tr></thead>
    <tbody>@forelse($history as $h)
        <tr><td class="small">{{ fmt_dt($h->escalated_at) }}</td><td><a href="{{ route('tickets.show', $h->service_ticket_id) }}">{{ $h->ticket->ticket_no }}</a></td><td>L{{ $h->level }}</td>
            <td>{{ fmt_minutes($h->elapsed_minutes) }}</td><td>{{ fmt_minutes($h->working_minutes) }}</td><td class="small">{{ $h->recipients }}</td><td>{!! \App\Support\TicketStatus::badge($h->ticket->status) !!}</td></tr>
    @empty <tr><td colspan="7" class="text-muted text-center">No escalations yet.</td></tr> @endforelse</tbody>
</table></div><div class="card-footer bg-white">{{ $history->links() }}</div></div>
@endsection
