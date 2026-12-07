@extends('layouts.app')
@section('title', 'Notification Templates')
@section('content')
<h4 class="mb-2">Notification Templates</h4>
<p class="small text-muted">Placeholders: <code>{ticket_no} {customer_name} {contact_person} {contact_number} {site_location} {site_address} {product_details} {problem_description} {received_at} {priority} {status} {branch_name} {coordinator_name} {coordinator_phone} {expected_next_update} {engineer_name} {engineer_link} {scheduled_attendance} {pending_reason} {next_action} {expected_resolution} {closed_at} {salesperson_name} {update_event} {reason} {escalation_level} {elapsed_time} {working_time} {responsible_person} {ticket_url} {company_short} {otp}</code></p>
<p class="small text-muted">WhatsApp: messages outside the 24-hour customer-service window must use a Meta-approved template. Enter the approved template name; the placeholders in the body (in order of appearance) are sent as template variables <code>@{{1}}, @{{2}}…</code>. Create the template in Meta with the same variables in the same order.</p>
<div class="accordion" id="tpl">
@foreach($rows as $key => $t)
    <div class="accordion-item">
        <h2 class="accordion-header"><button class="accordion-button collapsed py-2" data-bs-toggle="collapse" data-bs-target="#t{{ $loop->index }}">
            <i class="bi {{ $t->channel === 'email' ? 'bi-envelope' : 'bi-whatsapp text-success' }} me-2"></i> {{ $t->label }} <small class="text-muted ms-2">{{ $t->channel }}</small>
            @if($t->exists)<span class="badge bg-info ms-2">customised</span>@endif
        </button></h2>
        <div id="t{{ $loop->index }}" class="accordion-collapse collapse" data-bs-parent="#tpl">
            <form method="POST" action="{{ route('admin.templates.update') }}" class="accordion-body">@csrf @method('PUT')
                <input type="hidden" name="key" value="{{ $key }}">
                @if($t->channel === 'email')<input name="subject" value="{{ $t->subject }}" class="form-control form-control-sm mb-2" placeholder="Subject">@endif
                <textarea name="body" rows="8" class="form-control form-control-sm font-monospace mb-2" required>{{ $t->body }}</textarea>
                @if($t->channel === 'whatsapp')
                    <div class="row g-2 mb-2"><div class="col-md-6"><input name="wa_template_name" value="{{ $t->wa_template_name }}" class="form-control form-control-sm" placeholder="Approved template name (optional)"></div>
                        <div class="col-md-3"><input name="wa_template_lang" value="{{ $t->wa_template_lang }}" class="form-control form-control-sm" placeholder="Language e.g. en"></div></div>
                @endif
                <button class="btn btn-sm btn-brand">Save template</button>
            </form>
        </div>
    </div>
@endforeach
</div>
@endsection
