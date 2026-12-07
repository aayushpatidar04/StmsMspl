@extends('layouts.app')
@section('title', 'Engineer Assignment')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h4 class="mb-0">Engineer Assignment</h4>
    <form class="d-flex gap-2">
        <select name="branch_id" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">All my branches</option>
            @foreach($branches as $b)<option value="{{ $b->id }}" @selected($branchId == $b->id)>{{ $b->name }}</option>@endforeach
        </select>
    </form>
</div>
<div class="alert alert-light border small"><i class="bi bi-info-circle"></i> Engineer assignment is always a manual decision by the Service Coordinator. The engineer list below is reference information only — the system does not select or recommend engineers.</div>
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">Awaiting assignment / next visit ({{ $awaiting->count() }})</div>
            <div class="list-group list-group-flush">
                @forelse($awaiting as $t)
                    <a href="{{ route('tickets.show', $t) }}#assign" class="list-group-item list-group-item-action">
                        <div class="d-flex justify-content-between"><strong>{{ $t->ticket_no }}</strong>{!! \App\Support\TicketStatus::badge($t->status) !!}</div>
                        <div class="small">{{ $t->customer_name }} · {{ $t->city }} · {{ $t->category?->name }} · <span class="badge bg-{{ $t->priority?->color ?: 'secondary' }}">{{ $t->priority?->name }}</span></div>
                        @if($t->openPendingAction)<div class="small text-muted">Pending: {{ $t->openPendingAction->reason?->name }} – {{ $t->openPendingAction->next_action }}</div>@endif
                        <div class="small text-muted">Received {{ fmt_dt($t->received_at) }}</div>
                    </a>
                @empty
                    <div class="list-group-item text-muted">No tickets awaiting assignment.</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">Engineers – availability &amp; current calls</div>
            <div class="accordion accordion-flush" id="eng">
                @foreach($engineers as $e)
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed py-2" data-bs-toggle="collapse" data-bs-target="#e{{ $e->id }}">
                            <span class="me-auto">{{ $e->name }} <small class="text-muted">· {{ $e->branch->code }}{{ $e->skills ? ' · '.$e->skills : '' }}</small></span>
                            <span class="badge bg-{{ ['available'=>'success','busy'=>'warning','on_leave'=>'secondary','unavailable'=>'danger'][$e->availability] }} me-2">{{ \App\Models\Engineer::AVAILABILITY[$e->availability] }}</span>
                            <span class="badge bg-primary me-2">{{ $e->openAssignments->count() }} open</span>
                        </button></h2>
                        <div id="e{{ $e->id }}" class="accordion-collapse collapse" data-bs-parent="#eng">
                            <div class="accordion-body p-0">
                                <table class="table table-sm mb-0 small"><thead><tr><th>Ticket</th><th>Customer</th><th>Scheduled</th><th>State</th></tr></thead><tbody>
                                    @forelse($e->openAssignments as $a)
                                        <tr><td><a href="{{ route('tickets.show', $a->service_ticket_id) }}">{{ $a->ticket->ticket_no }}</a></td><td>{{ $a->ticket->customer_name }}, {{ $a->ticket->city }}</td>
                                            <td>{{ fmt_dt($a->plannedAt(), 'd-M h:i A') }}</td>
                                            <td>{{ $a->visit?->started_at && ! $a->visit?->ended_at ? 'In progress' : ($a->status === 'accepted' ? 'Scheduled' : 'Awaiting acceptance') }}</td></tr>
                                    @empty
                                        <tr><td colspan="4" class="text-muted">No open calls.</td></tr>
                                    @endforelse
                                </tbody></table>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
