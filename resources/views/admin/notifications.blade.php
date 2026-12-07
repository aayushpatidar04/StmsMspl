@extends('layouts.app')
@section('title', 'Notification Log')
@section('content')
<h4 class="mb-3">Notification Log</h4>
<form class="card card-body mb-3"><div class="row g-2 align-items-end">
    <div class="col-md-3"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Recipient or ticket no."></div>
    <div class="col-md-2"><select name="status" class="form-select form-select-sm"><option value="">All statuses</option>@foreach(['queued','sent','failed','skipped'] as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select></div>
    <div class="col-md-2"><select name="channel" class="form-select form-select-sm"><option value="">All channels</option>@foreach(['email','whatsapp'] as $s)<option @selected(request('channel') === $s)>{{ $s }}</option>@endforeach</select></div>
    <div class="col-auto"><button class="btn btn-sm btn-brand">Filter</button></div>
</div></form>
<div class="card"><div class="table-responsive"><table class="table table-sm mb-0 small">
    <thead><tr><th>Time</th><th>Ticket</th><th>Event</th><th>Channel</th><th>Recipient</th><th>Subject / message</th><th>Status</th><th>Attempts</th><th></th></tr></thead>
    <tbody>@foreach($logs as $l)
        <tr><td class="text-nowrap">{{ fmt_dt($l->created_at, 'd-M h:i A') }}</td><td>@if($l->ticket)<a href="{{ route('tickets.show', $l->service_ticket_id) }}">{{ $l->ticket->ticket_no }}</a>@endif</td>
            <td>{{ \App\Support\NotificationEvents::label($l->event) }}</td><td>{{ $l->channel }}</td><td>{{ $l->recipient_name }}<div class="text-muted">{{ $l->recipient }}</div></td>
            <td style="max-width:300px">{{ \Illuminate\Support\Str::limit($l->subject ?: $l->body, 90) }}</td>
            <td><span class="badge bg-{{ ['sent'=>'success','failed'=>'danger','queued'=>'warning'][$l->status] ?? 'secondary' }}">{{ $l->status }}</span>{{ $l->delivery_status ? ' / '.$l->delivery_status : '' }}@if($l->error)<div class="text-danger">{{ \Illuminate\Support\Str::limit($l->error, 120) }}</div>@endif</td>
            <td>{{ $l->attempts }}</td>
            <td>@if($l->status !== 'sent')<form method="POST" action="{{ route('admin.notifications.retry', $l) }}">@csrf<button class="btn btn-sm btn-outline-primary py-0">Retry</button></form>@endif</td></tr>
    @endforeach</tbody>
</table></div><div class="card-footer bg-white">{{ $logs->links() }}</div></div>
@endsection
