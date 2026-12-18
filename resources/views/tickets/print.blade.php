<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>{{ $ticket->ticket_no }}</title>
<link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
<style>body{font-size:12px;padding:20px} th{width:180px;background:#f4f6f9}</style></head>
<body onload="window.print()">
@php($t = $ticket)
<div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
    <div>@if(setting('logo_path'))<img src="{{ asset(setting('logo_path')) }}" style="height:40px">@endif <strong>{{ setting('company_name') ?: config('stms.company_name') }}</strong></div>
    <div class="text-end"><h5 class="mb-0">Service Ticket {{ $t->ticket_no }}</h5><div>{{ \App\Support\TicketStatus::label($t->status) }} · Printed {{ now()->format('d-M-Y h:i A') }}</div></div>
</div>
<table class="table table-bordered table-sm">
    <tr><th>Branch</th><td>{{ $t->branch->name }}</td><th>Category / Coverage</th><td>{{ $t->category?->name }} / {{ $t->coverage?->name }}</td></tr>
    <tr><th>Customer</th><td>{{ $t->customer_name }}</td><th>Contact</th><td>{{ $t->contact_person }}, {{ $t->contact_number }}, {{ $t->contact_email }}</td></tr>
    <tr><th>Site</th><td colspan="3">{{ $t->site_address }}, {{ $t->city }} {{ $t->pin_code }}</td></tr>
    <tr><th>Products</th><td colspan="3">
        @forelse($t->products as $product)
            <div>{{ $product->summary() ?: 'Product details not provided' }}@if($product->serial_number) · S/N {{ $product->serial_number }}@endif</div>
        @empty
            {{ $t->productSummary() }}@if($t->serial_number) · S/N {{ $t->serial_number }}@endif
        @endforelse
    </td></tr>
    <tr><th>Complaint</th><td colspan="3">{{ $t->problem_description }}</td></tr>
    <tr><th>Received</th><td>{{ fmt_dt($t->received_at) }}</td><th>Acknowledged</th><td>{{ fmt_dt($t->acknowledged_at) }}</td></tr>
    <tr><th>Resolved</th><td>{{ fmt_dt($t->resolved_at) }}</td><th>Closed</th><td>{{ fmt_dt($t->closed_at) }}</td></tr>
    <tr><th>Salesperson</th><td>{{ $t->salesperson?->name }}</td><th>Priority</th><td>{{ $t->priority?->name }}</td></tr>
</table>
<h6>Visits</h6>
<table class="table table-bordered table-sm"><thead><tr><th>#</th><th>Engineer</th><th>Start</th><th>End</th><th>Outcome</th><th>FSR</th></tr></thead><tbody>
@forelse($t->visits as $v)<tr><td>{{ $v->visit_no }}</td><td>{{ $v->engineer->name }}</td><td>{{ fmt_dt($v->started_at) }}</td><td>{{ fmt_dt($v->ended_at) }}</td><td>{{ $v->outcomeLabel() }}</td><td>{{ ucfirst($v->fsr_status) }}</td></tr>
@empty<tr><td colspan="6">No visits</td></tr>@endforelse
</tbody></table>
<h6>Status history</h6>
<table class="table table-bordered table-sm"><tbody>
@foreach($t->statusHistory as $h)<tr><td style="width:160px">{{ fmt_dt($h->created_at) }}</td><td style="width:200px">{{ \App\Support\TicketStatus::label($h->to_status) }}</td><td>{{ $h->actor_label }} {{ $h->remarks ? '– '.$h->remarks : '' }}</td></tr>@endforeach
</tbody></table>
</body></html>
