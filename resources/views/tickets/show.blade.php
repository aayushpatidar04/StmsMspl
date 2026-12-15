@extends('layouts.app')
@section('title', $ticket->ticket_no)
@php
    $t = $ticket;
    $asg = $t->currentAssignment;
    $canAssign = auth()->user()->can('tickets.assign') && in_array($t->status, \App\Support\TicketStatus::ASSIGNABLE, true);
@endphp
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h4 class="mb-1">{{ $t->ticket_no }} {!! \App\Support\TicketStatus::badge($t->status) !!}
            @if($t->escalation_level > 1)<span class="badge bg-danger">Escalation L{{ $t->escalation_level }}</span>@endif
            @if($t->priority)<span class="badge bg-{{ $t->priority->color ?: 'secondary' }}">{{ $t->priority->name }}</span>@endif
        </h4>
        <div class="text-muted small">{{ $t->branch->name }} · {{ $t->category?->name ?? 'Category not set' }} · {{ $t->coverage?->name ?? 'Coverage not set' }} · Source: {{ $t->source?->name ?? '—' }}</div>
    </div>
    <a href="{{ route('tickets.print', $t) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> Print</a>
</div>

@if(session('engineer_link'))
    <div class="alert alert-info">
        <strong><i class="bi bi-link-45deg"></i> Secure engineer link</strong> (shown once – share manually if WhatsApp delivery fails):
        <div class="input-group mt-1"><input id="engLink" class="form-control form-control-sm" readonly value="{{ session('engineer_link') }}">
            <button class="btn btn-sm btn-outline-primary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('engLink').value);this.textContent='Copied'">Copy</button>
            <a class="btn btn-sm btn-success" target="_blank" href="https://wa.me/{{ $asg ? \App\Services\WhatsAppService::normalise($asg->engineer->whatsappNumber()) : '' }}?text={{ urlencode('Service ticket '.$t->ticket_no.': '.session('engineer_link')) }}"><i class="bi bi-whatsapp"></i> Share</a>
        </div>
    </div>
@endif

@if($duplicates->isNotEmpty())
    <div class="alert alert-warning small"><strong><i class="bi bi-exclamation-triangle"></i> Possible duplicate open tickets:</strong>
        @foreach($duplicates as $d)<a href="{{ route('tickets.show', $d) }}">{{ $d->ticket_no }}</a> ({{ $d->customer_name }}, {{ \App\Support\TicketStatus::label($d->status) }})@if(! $loop->last), @endif @endforeach
    </div>
@endif

<div class="row g-3">
    {{-- ================= LEFT: details ================= --}}
    <div class="col-xl-8">
        <div class="card mb-3">
            <div class="card-header">Customer, product &amp; complaint</div>
            <div class="card-body row">
                <div class="col-md-6">
                    <dl class="dl-grid mb-3">
                        <dt>Customer</dt><dd class="mb-0 fw-semibold">{{ $t->customer_name }}</dd>
                        <dt>Contact person</dt><dd class="mb-0">{{ $t->contact_person }}</dd>
                        <dt>Phone</dt><dd class="mb-0"><a href="tel:{{ $t->contact_number }}">{{ $t->contact_number }}</a></dd>
                        <dt>Email</dt><dd class="mb-0">{{ $t->contact_email }}</dd>
                        <dt>Site</dt><dd class="mb-0">{{ $t->site_address }}, {{ $t->city }} {{ $t->pin_code }} <a href="{{ $t->mapsUrl() }}" target="_blank"><i class="bi bi-geo-alt"></i></a></dd>
                        <dt>Salesperson</dt><dd class="mb-0">{{ $t->salesperson?->name ?? '—' }}</dd>
                        @if($t->requester_name)<dt>Requested by</dt><dd class="mb-0">{{ $t->requester_name }} {{ $t->requester_email }}</dd>@endif
                    </dl>
                </div>
                <div class="col-md-6">
                    <dl class="dl-grid mb-3">
                        <dt>Make / Model</dt><dd class="mb-0">{{ $t->product_make ?: '—' }} / {{ $t->product_model ?: '—' }}</dd>
                        <dt>Capacity</dt><dd class="mb-0">{{ $t->product_capacity ?: '—' }}</dd>
                        <dt>Serial no.</dt><dd class="mb-0">{{ $t->serial_number ?: '—' }}</dd>
                        <dt>Principal ref.</dt><dd class="mb-0">{{ $t->principal_ref ?: '—' }}</dd>
                        @foreach((array) $t->extra_fields as $k => $v)<dt>{{ ucwords(str_replace('_', ' ', $k)) }}</dt><dd class="mb-0">{{ $v }}</dd>@endforeach
                        @if($t->pm_due_date)<dt>PM due</dt><dd class="mb-0">{{ $t->pm_due_date->format('d-M-Y') }}</dd>@endif
                    </dl>
                </div>
                <div class="col-12"><div class="p-2 bg-light rounded"><span class="text-muted small">Complaint</span><div style="white-space:pre-line">{{ $t->problem_description }}</div></div></div>
                @if($t->remote_resolution)<div class="col-12 mt-2"><div class="p-2 bg-success-subtle rounded"><span class="small text-muted">Remote resolution</span><div>{{ $t->remote_resolution_details }}</div></div></div>@endif
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">Key timestamps</div>
            <div class="card-body">
                <div class="row small g-2">
                    @foreach([
                        'Request received' => $t->received_at, 'Ticket registered' => $t->registered_at, 'Acknowledged' => $t->acknowledged_at,
                        'Assigned' => $t->assignments->first()?->assigned_at, 'Engineer accepted' => $t->assignments->whereNotNull('accepted_at')->first()?->accepted_at,
                        'First attendance' => $t->visits->first()?->started_at, 'Technical resolution' => $t->resolved_at,
                        'Customer confirmation' => $t->customer_confirmed_at, 'Final closure' => $t->closed_at,
                    ] as $label => $dt)
                        <div class="col-6 col-md-4"><div class="text-muted">{{ $label }}</div><div class="fw-semibold">{{ fmt_dt($dt) }}</div></div>
                    @endforeach
                </div>
                <hr>
                <div class="row small">
                    <div class="col-md-4"><span class="text-muted">Actual elapsed {{ $t->acknowledged_at ? 'to acknowledgement' : 'so far' }}:</span> <strong>{{ fmt_minutes($esc['elapsed_minutes']) }}</strong></div>
                    <div class="col-md-4"><span class="text-muted">Working hours {{ $t->acknowledged_at ? 'to acknowledgement' : 'so far' }}:</span> <strong>{{ fmt_minutes($esc['working_minutes']) }}</strong></div>
                    <div class="col-md-4">@if($esc['next_at'])<span class="text-muted">Next escalation:</span> <strong class="text-danger">L{{ $esc['next_level'] }} at {{ fmt_dt($esc['next_at']) }}</strong>@else<span class="text-muted">Acknowledgement by:</span> <strong>{{ $t->acknowledgedBy?->name ?? '—' }}</strong>@endif</div>
                    @if($t->status === \App\Support\TicketStatus::NEW && $esc['clock_started_at'] && $esc['clock_started_at']->gt($t->received_at))
                        <div class="col-12 text-muted mt-1"><i class="bi bi-info-circle"></i> Received outside working hours – escalation clock started at {{ fmt_dt($esc['clock_started_at']) }}.</div>
                    @endif
                </div>
            </div>
        </div>

        @if($sla)
        <div class="card mb-3">
            <div class="card-header">SLA monitoring <small class="text-muted fw-normal">(working hours from request receipt)</small></div>
            <div class="table-responsive"><table class="table table-sm mb-0 small">
                <thead><tr><th>Activity</th><th>Target</th><th>Due</th><th>Done</th><th>Status</th></tr></thead>
                <tbody>@foreach($sla as $r)
                    <tr><td>{{ $r['label'] }}</td><td>{{ $r['hours'] }} h</td><td>{{ fmt_dt($r['due']) }}</td><td>{{ fmt_dt($r['done']) }}</td>
                        <td><span class="badge bg-{{ ['met'=>'success','breached'=>'danger','overdue'=>'danger','due'=>'warning'][$r['state']] ?? 'secondary' }}">{{ ucfirst($r['state']) }}</span></td></tr>
                @endforeach</tbody>
            </table></div>
        </div>
        @endif

        {{-- Assignments & visits --}}
        <div class="card mb-3">
            <div class="card-header">Engineer assignments &amp; service visits</div>
            <div class="card-body">
                @forelse($t->assignments->reverse() as $a)
                    <div class="border rounded p-2 mb-2 {{ in_array($a->status, ['active','accepted']) ? 'border-primary' : '' }}">
                        <div class="d-flex justify-content-between flex-wrap">
                            <div><strong>{{ $a->engineer->name }}</strong>@if($a->supportEngineer) + {{ $a->supportEngineer->name }} (support)@endif
                                <span class="badge bg-light text-dark">{{ \App\Models\TicketAssignment::KINDS[$a->kind] }}</span>
                                <span class="badge bg-{{ ['active'=>'warning','accepted'=>'primary','declined'=>'danger','superseded'=>'secondary','completed'=>'success'][$a->status] ?? 'secondary' }}">{{ ucfirst($a->status) }}</span></div>
                            <div class="small text-muted">Assigned {{ fmt_dt($a->assigned_at) }} by {{ $a->assignedBy?->name }}</div>
                        </div>
                        <div class="small mt-1">Planned: <strong>{{ fmt_dt($a->plannedAt()) }}</strong>
                            @if($a->accepted_at) · Accepted {{ fmt_dt($a->accepted_at) }} ({{ fmt_minutes((int) $a->assigned_at->diffInMinutes($a->accepted_at)) }})@endif
                            @if($a->decline_reason) · <span class="text-danger">Declined: {{ $a->decline_reason }}</span>@endif
                            @if($a->change_reason) · Reason: {{ $a->change_reason }}@endif
                            @if($a->instructions)<div class="text-muted">Instructions: {{ $a->instructions }}</div>@endif
                            @if($a->tools_spares)<div class="text-muted">Tools / spares: {{ $a->tools_spares }}</div>@endif
                        </div>
                        @if($v = $t->visits->firstWhere('ticket_assignment_id', $a->id))
                            <div class="bg-light rounded p-2 mt-2 small">
                                <div class="fw-semibold mb-1">Visit #{{ $v->visit_no }} — {{ $v->outcomeLabel() }}
                                    @if($v->participants->count() > 1)<span class="text-muted">(joint: {{ $v->participants->pluck('engineer.name')->implode(', ') }})</span>@endif</div>
                                <div class="row g-1">
                                    <div class="col-6 col-md-3">Travel: {{ fmt_dt($v->travel_started_at, 'd-M h:i A') }}</div>
                                    <div class="col-6 col-md-3">Start: {{ fmt_dt($v->started_at, 'd-M h:i A') }}</div>
                                    <div class="col-6 col-md-3">End: {{ fmt_dt($v->ended_at, 'd-M h:i A') }}</div>
                                    <div class="col-6 col-md-3">Submitted: {{ fmt_dt($v->submitted_at, 'd-M h:i A') }}</div>
                                    <div class="col-6 col-md-3">At site: {{ fmt_minutes($v->siteMinutes()) }}</div>
                                    <div class="col-6 col-md-3">Attendance delay: {{ fmt_minutes($v->attendanceDelayMinutes()) }}</div>
                                    <div class="col-6 col-md-3">Travel time: {{ fmt_minutes($v->travelMinutes()) }}</div>
                                    <div class="col-6 col-md-3">FSR delay: {{ fmt_minutes($v->fsrDelayMinutes()) }}</div>
                                </div>
                                @if($v->remarks)<div class="mt-1">Remarks: {{ $v->remarks }}</div>@endif
                                @if($v->start_lat)<div class="mt-1"><a target="_blank" href="https://maps.google.com/?q={{ $v->start_lat }},{{ $v->start_lng }}"><i class="bi bi-geo"></i> Start location</a></div>@endif
                                @foreach($v->updates as $up)<div class="mt-1"><i class="bi bi-chat-left-dots"></i> {{ $up->type === 'tech_support' ? 'Tech support: ' : '' }}{{ $up->note }} <span class="text-muted">{{ fmt_dt($up->created_at, 'd-M h:i A') }}</span></div>@endforeach

                                <div class="mt-2"><strong>FSR</strong> <span class="badge bg-{{ ['verified'=>'success','submitted'=>'warning','rejected'=>'danger'][$v->fsr_status] ?? 'secondary' }}">{{ ucfirst($v->fsr_status) }}</span></div>
                                <div class="d-flex flex-wrap gap-2 mt-1">
                                    @foreach($v->fsrs->where('status', '!=', 'superseded') as $f)
                                        <a href="{{ route('files.fsr', $f) }}" target="_blank" class="border rounded p-1 bg-white text-decoration-none small {{ $f->status === 'rejected' ? 'opacity-50' : '' }}" title="v{{ $f->version }} {{ $f->status }}">
                                            @if($f->isImage())<img src="{{ route('files.fsr', $f) }}" style="height:70px">@else<i class="bi bi-file-earmark-pdf fs-3"></i>@endif
                                            <div>v{{ $f->version }} · {{ $f->status }}</div>
                                        </a>
                                    @endforeach
                                </div>
                                @if($v->fsr_status === 'submitted')
                                    @can('fsr.verify')
                                        <div class="row g-2 mt-2">
                                            <form method="POST" action="{{ route('fsr.verify', $v) }}" class="col-md-6">@csrf
                                                <div class="form-check"><input class="form-check-input" type="checkbox" name="readable" value="1" id="rd{{ $v->id }}" required><label class="form-check-label" for="rd{{ $v->id }}">FSR is readable &amp; complete</label></div>
                                                <input name="remarks" class="form-control form-control-sm my-1" placeholder="Remarks (optional)">
                                                <button class="btn btn-sm btn-success"><i class="bi bi-check2"></i> Verify FSR</button>
                                            </form>
                                            <form method="POST" action="{{ route('fsr.reject', $v) }}" class="col-md-6">@csrf
                                                <input name="remarks" class="form-control form-control-sm mb-1" placeholder="Rejection remarks (required)" required minlength="5">
                                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x"></i> Reject &amp; request resubmission</button>
                                            </form>
                                        </div>
                                    @endcan
                                @endif
                                @foreach($v->fsrs->whereIn('status', ['verified','rejected'])->unique('version') as $f)
                                    <div class="text-muted mt-1">v{{ $f->version }} {{ $f->status }} by {{ $f->reviewer?->name }} {{ fmt_dt($f->reviewed_at) }} {{ $f->review_remarks ? '– '.$f->review_remarks : '' }}</div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-muted mb-0">No engineer assigned yet.</p>
                @endforelse
            </div>
        </div>

        @if($t->pendingActions->isNotEmpty())
        <div class="card mb-3">
            <div class="card-header">Pending actions</div>
            <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th>Reason</th><th>Next action</th><th>Responsible</th><th>Expected</th><th>Next cust. update</th><th>State</th></tr></thead>
                <tbody>@foreach($t->pendingActions as $p)
                    <tr class="{{ $p->isOverdue() ? 'table-danger' : '' }}"><td>{{ $p->reason?->name }}</td><td>{{ $p->next_action }}@if($p->remarks)<div class="small text-muted">{{ $p->remarks }}</div>@endif</td><td>{{ $p->responsible_person }}</td>
                        <td>{{ $p->expected_resolution_date?->format('d-M-Y') }}</td><td>{{ $p->next_customer_update_date?->format('d-M-Y') }}</td><td>{{ $p->is_open ? 'Open' : 'Closed' }}</td></tr>
                @endforeach</tbody>
            </table></div>
        </div>
        @endif

        <div class="row g-3">
            <div class="col-md-6">
                <div class="card mb-3 h-100">
                    <div class="card-header">Communications</div>
                    <div class="card-body small">
                        @forelse($t->communications as $c)
                            <div class="mb-2"><span class="badge bg-light text-dark">{{ config('stms.communication_channels.'.$c->channel) }}</span> {{ $c->note }}<div class="text-muted">{{ $c->user?->name }} · {{ fmt_dt($c->created_at) }}</div></div>
                        @empty <span class="text-muted">None recorded.</span> @endforelse
                        @can('tickets.update')
                            <form method="POST" action="{{ route('tickets.communication', $t) }}" class="mt-2">@csrf
                                <div class="input-group input-group-sm">
                                    <select name="channel" class="form-select" style="max-width:120px">@foreach(config('stms.communication_channels') as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                                    <input name="note" class="form-control" placeholder="Add communication / note" required><button class="btn btn-outline-primary">Add</button>
                                </div>
                            </form>
                        @endcan
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card mb-3 h-100">
                    <div class="card-header">Attachments</div>
                    <div class="card-body small">
                        @forelse($t->attachments as $a)
                            <div><a href="{{ route('files.attachment', $a) }}" target="_blank"><i class="bi bi-paperclip"></i> {{ $a->original_name }}</a> <span class="text-muted">({{ number_format($a->size / 1024) }} KB, {{ $a->uploaded_by_label }})</span></div>
                        @empty <span class="text-muted">No attachments.</span> @endforelse
                        @if($t->confirmation_attachment)<div><a href="{{ route('files.confirmation', $t) }}" target="_blank"><i class="bi bi-patch-check"></i> Customer confirmation evidence</a></div>@endif
                        @can('tickets.update')
                            <form method="POST" action="{{ route('tickets.attach', $t) }}" enctype="multipart/form-data" class="mt-2">@csrf
                                <div class="input-group input-group-sm"><input type="file" name="files[]" multiple class="form-control" required><button class="btn btn-outline-primary">Upload</button></div>
                            </form>
                        @endcan
                    </div>
                </div>
            </div>
        </div>

        @if($previous->isNotEmpty())
        <div class="card my-3">
            <div class="card-header">Previous tickets (same phone / serial number)</div>
            <div class="table-responsive"><table class="table table-sm mb-0"><tbody>
                @foreach($previous as $p)<tr><td><a href="{{ route('tickets.show', $p) }}">{{ $p->ticket_no }}</a></td><td>{{ fmt_dt($p->received_at, 'd-M-Y') }}</td><td>{{ \Illuminate\Support\Str::limit($p->problem_description, 60) }}</td><td>{!! \App\Support\TicketStatus::badge($p->status) !!}</td></tr>@endforeach
            </tbody></table></div>
        </div>
        @endif

        <div class="card my-3">
            <div class="card-header d-flex justify-content-between">History
                <ul class="nav nav-pills small" role="tablist">
                    <li class="nav-item"><button class="nav-link py-0 active" data-bs-toggle="pill" data-bs-target="#hStatus">Status</button></li>
                    <li class="nav-item"><button class="nav-link py-0" data-bs-toggle="pill" data-bs-target="#hEsc">Escalations</button></li>
                    <li class="nav-item"><button class="nav-link py-0" data-bs-toggle="pill" data-bs-target="#hNotif">Notifications</button></li>
                    <li class="nav-item"><button class="nav-link py-0" data-bs-toggle="pill" data-bs-target="#hTime">Time corrections</button></li>
                </ul>
            </div>
            <div class="card-body tab-content small">
                <div class="tab-pane fade show active timeline" id="hStatus">
                    @foreach($t->statusHistory as $h)
                        <div class="item"><strong>{{ \App\Support\TicketStatus::label($h->to_status) }}</strong> <span class="text-muted">{{ fmt_dt($h->created_at) }} · {{ $h->actor_label }}</span>@if($h->remarks)<div>{{ $h->remarks }}</div>@endif</div>
                    @endforeach
                </div>
                <div class="tab-pane fade" id="hEsc">
                    <table class="table table-sm"><thead><tr><th>Level</th><th>At</th><th>Elapsed</th><th>Working</th><th>Notified</th></tr></thead><tbody>
                    @foreach($t->escalations as $e)<tr><td>L{{ $e->level }}</td><td>{{ fmt_dt($e->escalated_at) }}</td><td>{{ fmt_minutes($e->elapsed_minutes) }}</td><td>{{ fmt_minutes($e->working_minutes) }}</td><td>{{ $e->recipients }}</td></tr>@endforeach
                    </tbody></table>
                </div>
                <div class="tab-pane fade" id="hNotif">
                    <table class="table table-sm"><thead><tr><th>Time</th><th>Event</th><th>Channel</th><th>To</th><th>Status</th></tr></thead><tbody>
                    @foreach($t->notificationLogs as $n)<tr><td>{{ fmt_dt($n->created_at, 'd-M h:i A') }}</td><td>{{ \App\Support\NotificationEvents::label($n->event) }}</td><td>{{ $n->channel }}</td><td>{{ $n->recipient_name ?: $n->recipient }}</td>
                        <td><span class="badge bg-{{ ['sent'=>'success','failed'=>'danger','queued'=>'warning'][$n->status] ?? 'secondary' }}" title="{{ $n->error }}">{{ $n->status }}{{ $n->delivery_status ? ' / '.$n->delivery_status : '' }}</span></td></tr>@endforeach
                    </tbody></table>
                </div>
                <div class="tab-pane fade" id="hTime">
                    @forelse($t->timestampCorrections as $c)<div>{{ fmt_dt($c->created_at) }} – {{ $c->user?->name }} changed request receipt time from {{ fmt_dt($c->old_value) }} to {{ fmt_dt($c->new_value) }}. Reason: {{ $c->reason }}</div>
                    @empty <span class="text-muted">No corrections.</span> @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- ================= RIGHT: actions ================= --}}
    <div class="col-xl-4">
        @if($t->status === \App\Support\TicketStatus::NEW)
            @can('tickets.acknowledge')
            <div class="card mb-3 border-danger">
                <div class="card-header bg-danger text-white"><i class="bi bi-check2-square"></i> Acknowledge service request</div>
                <form method="POST" action="{{ route('tickets.acknowledge', $t) }}" class="card-body">@csrf
                    <p class="small text-muted">Verify and correct the details below. Viewing the ticket is not acknowledgement.</p>
                    <div class="mb-2"><label class="form-label small req">Customer</label><input name="customer_name" value="{{ old('customer_name', $t->customer_name) }}" class="form-control form-control-sm" required></div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small req">Contact person</label><input name="contact_person" value="{{ old('contact_person', $t->contact_person) }}" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="form-label small req">Phone</label><input name="contact_number" value="{{ old('contact_number', $t->contact_number) }}" class="form-control form-control-sm" required></div>
                    </div>
                    <div class="mb-2"><label class="form-label small req">Email</label><input type="email" name="contact_email" value="{{ old('contact_email', $t->contact_email) }}" class="form-control form-control-sm" required></div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small">Make</label><input name="product_make" value="{{ old('product_make', $t->product_make) }}" class="form-control form-control-sm"></div>
                        <div class="col-6"><label class="form-label small">Model</label><input name="product_model" value="{{ old('product_model', $t->product_model) }}" class="form-control form-control-sm"></div>
                        <div class="col-6"><label class="form-label small">Capacity</label><input name="product_capacity" value="{{ old('product_capacity', $t->product_capacity) }}" class="form-control form-control-sm"></div>
                        <div class="col-6"><label class="form-label small">Serial no.</label><input name="serial_number" value="{{ old('serial_number', $t->serial_number) }}" class="form-control form-control-sm"></div>
                    </div>
                    <div class="mb-2"><label class="form-label small req">Complaint</label><textarea name="problem_description" rows="2" class="form-control form-control-sm" required>{{ old('problem_description', $t->problem_description) }}</textarea></div>
                    <div class="mb-2"><label class="form-label small req">Service category</label><select name="category_id" class="form-select form-select-sm" required><option value="">Select…</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $t->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small req">Coverage</label><select name="coverage_id" class="form-select form-select-sm" required><option value="">Select…</option>@foreach($coverages as $c)<option value="{{ $c->id }}" @selected(old('coverage_id', $t->coverage_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                        <div class="col-6"><label class="form-label small req">Priority</label><select name="priority_id" class="form-select form-select-sm" required>@foreach($priorities as $c)<option value="{{ $c->id }}" @selected(old('priority_id', $t->priority_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
                    </div>
                    <div class="mb-2"><label class="form-label small req">Expected next update</label><input type="datetime-local" name="expected_next_update_at" value="{{ old('expected_next_update_at', now()->addHours(4)->format('Y-m-d\TH:i')) }}" class="form-control form-control-sm" required></div>
                    <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="verified" value="1" id="verified" required><label class="form-check-label small" for="verified">I have verified customer, product and complaint details</label></div>
                    <button class="btn btn-danger w-100"><i class="bi bi-check2"></i> Acknowledge Service Request</button>
                </form>
            </div>
            @endcan
        @endif

        @if($asg)
            <div class="card mb-3">
                <div class="card-header">Current assignment</div>
                <div class="card-body small">
                    <div><strong>{{ $asg->engineer->name }}</strong> · <a href="tel:{{ $asg->engineer->mobile }}">{{ $asg->engineer->mobile }}</a></div>
                    <div>Planned: {{ fmt_dt($asg->plannedAt()) }} · {{ $asg->accepted_at ? 'Accepted' : 'Awaiting acceptance' }}</div>
                    @can('tickets.assign')
                        <form method="POST" action="{{ route('tickets.link', $t) }}" class="mt-2" data-confirm="Generate a new link? The previous link will stop working.">@csrf<button class="btn btn-sm btn-outline-secondary"><i class="bi bi-link"></i> Regenerate / share secure link</button></form>
                    @endcan
                </div>
            </div>
        @endif

        @if($canAssign)
            <div class="card mb-3 border-primary">
                <div class="card-header"><i class="bi bi-person-plus"></i> {{ $asg ? 'Reassign / reschedule' : ($t->visits->isNotEmpty() ? 'Schedule next visit' : 'Assign engineer') }}</div>
                <form method="POST" action="{{ route('tickets.assign', $t) }}" class="card-body">@csrf
                    <p class="small text-muted mb-2">Choose the engineer yourself. The list is for reference only; the system does not recommend anyone. <a href="{{ route('assignments.index', ['branch_id' => $t->branch_id]) }}" target="_blank">View engineer workload →</a></p>
                    <div class="mb-2"><label class="form-label small req">Primary engineer</label>
                        <select name="engineer_id" class="form-select form-select-sm" required><option value="">Select…</option>
                            @foreach($engineers as $e)<option value="{{ $e->id }}" @selected(old('engineer_id', $asg?->engineer_id) == $e->id)>{{ $e->name }} — {{ \App\Models\Engineer::AVAILABILITY[$e->availability] }}, {{ $e->open_assignments_count }} open call(s)</option>@endforeach
                        </select></div>
                    <div class="mb-2"><label class="form-label small">Supporting engineer</label>
                        <select name="support_engineer_id" class="form-select form-select-sm"><option value="">— None —</option>
                            @foreach($engineers as $e)<option value="{{ $e->id }}" @selected(old('support_engineer_id') == $e->id)>{{ $e->name }}</option>@endforeach
                        </select></div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small req">Planned date</label><input type="date" name="planned_date" min="{{ today()->toDateString() }}" value="{{ old('planned_date', today()->toDateString()) }}" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="form-label small">Planned time</label><input type="time" name="planned_time" value="{{ old('planned_time') }}" class="form-control form-control-sm"></div>
                    </div>
                    <div class="mb-2"><label class="form-label small">Expected completion</label><input type="datetime-local" name="expected_completion_at" value="{{ old('expected_completion_at') }}" class="form-control form-control-sm"></div>
                    <div class="mb-2"><label class="form-label small">Special instructions</label><textarea name="instructions" rows="2" class="form-control form-control-sm">{{ old('instructions') }}</textarea></div>
                    <div class="mb-2"><label class="form-label small">Tools / spare parts</label><input name="tools_spares" value="{{ old('tools_spares') }}" class="form-control form-control-sm"></div>
                    @if($asg || $t->visits->isNotEmpty())
                        <div class="mb-2"><label class="form-label small req">Reason for {{ $asg ? 'reassignment / rescheduling' : 'further visit' }}</label><input name="change_reason" value="{{ old('change_reason') }}" class="form-control form-control-sm" required></div>
                    @endif
                    <button class="btn btn-primary w-100"><i class="bi bi-whatsapp"></i> Confirm assignment &amp; notify</button>
                </form>
            </div>
        @endif

        @can('tickets.update')
            @if($t->isOpen() && $t->status !== \App\Support\TicketStatus::NEW)
            <div class="card mb-3">
                <div class="card-header" data-bs-toggle="collapse" data-bs-target="#pendForm" role="button"><i class="bi bi-pause-circle"></i> Mark pending / update pending action <i class="bi bi-chevron-down float-end"></i></div>
                <form method="POST" action="{{ route('tickets.pending', $t) }}" class="card-body collapse {{ $t->status === \App\Support\TicketStatus::PENDING && ! $t->openPendingAction?->next_customer_update_date ? 'show' : '' }}" id="pendForm">@csrf
                    @php($pa = $t->openPendingAction)
                    <div class="mb-2"><label class="form-label small req">Pending reason</label><select name="reason_id" class="form-select form-select-sm" required>@foreach($pendingReasons as $r)<option value="{{ $r->id }}" @selected(old('reason_id', $pa?->reason_id) == $r->id)>{{ $r->name }}</option>@endforeach</select></div>
                    <div class="mb-2"><label class="form-label small req">Next action</label><input name="next_action" value="{{ old('next_action', $pa?->next_action) }}" class="form-control form-control-sm" required></div>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><label class="form-label small req">Responsible person</label><input name="responsible_person" value="{{ old('responsible_person', $pa?->responsible_person ?? auth()->user()->name) }}" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="form-label small">Responsible email</label><input type="email" name="responsible_email" value="{{ old('responsible_email', $pa?->responsible_email ?? auth()->user()->email) }}" class="form-control form-control-sm"></div>
                        <div class="col-6"><label class="form-label small req">Expected resolution</label><input type="date" name="expected_resolution_date" value="{{ old('expected_resolution_date', $pa?->expected_resolution_date?->toDateString()) }}" class="form-control form-control-sm" required></div>
                        <div class="col-6"><label class="form-label small req">Next customer update</label><input type="date" name="next_customer_update_date" value="{{ old('next_customer_update_date', $pa?->next_customer_update_date?->toDateString()) }}" class="form-control form-control-sm" required></div>
                    </div>
                    <div class="mb-2"><label class="form-label small">Remarks</label><textarea name="remarks" rows="2" class="form-control form-control-sm">{{ old('remarks') }}</textarea></div>
                    <button class="btn btn-sm btn-warning w-100">Save pending action</button>
                </form>
            </div>
            @endif
        @endcan

        @can('tickets.close')
            @if($t->isOpen() && ! in_array($t->status, [\App\Support\TicketStatus::NEW, \App\Support\TicketStatus::IN_PROGRESS, \App\Support\TicketStatus::AWAITING_CUSTOMER_CONFIRMATION, \App\Support\TicketStatus::READY_FOR_CLOSURE, \App\Support\TicketStatus::AWAITING_FSR_VERIFICATION, \App\Support\TicketStatus::RESOLVED]))
            <div class="card mb-3">
                <div class="card-header" data-bs-toggle="collapse" data-bs-target="#remoteForm" role="button"><i class="bi bi-headset"></i> Resolved remotely (no site visit) <i class="bi bi-chevron-down float-end"></i></div>
                <form method="POST" action="{{ route('tickets.remote', $t) }}" class="card-body collapse" id="remoteForm">@csrf
                    <textarea name="details" rows="3" class="form-control form-control-sm mb-2" placeholder="Remote resolution details" required minlength="10"></textarea>
                    <button class="btn btn-sm btn-outline-success w-100">Record remote resolution</button>
                </form>
            </div>
            @endif

            {{-- Client confirmation step disabled: FSR verification now jumps directly to final closure --}}
            {{-- @if(in_array($t->status, [\App\Support\TicketStatus::RESOLVED, \App\Support\TicketStatus::AWAITING_FSR_VERIFICATION, \App\Support\TicketStatus::AWAITING_CUSTOMER_CONFIRMATION]))
            <div class="card mb-3 border-success">
                <div class="card-header"><i class="bi bi-telephone-inbound"></i> Customer satisfactory completion confirmation</div>
                <form method="POST" action="{{ route('tickets.confirmation', $t) }}" enctype="multipart/form-data" class="card-body">@csrf
                    @if($t->customer_confirmed_at)<div class="alert alert-success small py-1">Recorded {{ fmt_dt($t->customer_confirmed_at) }} via {{ config('stms.confirmation_methods.'.$t->confirmation_method) }}</div>@endif
                    <select name="confirmation_method" class="form-select form-select-sm mb-2" required>@foreach(config('stms.confirmation_methods') as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                    <textarea name="confirmation_details" rows="2" class="form-control form-control-sm mb-2" placeholder="Who confirmed, when, what was said" required></textarea>
                    <input type="file" name="evidence" class="form-control form-control-sm mb-2"><div class="form-text mb-2">Optional evidence (email screenshot, signed FSR etc.)</div>
                    <button class="btn btn-sm btn-success w-100">Record confirmation</button>
                </form>
            </div>
            @endif --}}

            @if($t->isOpen() && $t->status !== \App\Support\TicketStatus::NEW)
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-lock"></i> Ticket closure</div>
                <div class="card-body">
                    @if($closureBlockers)
                        <p class="small mb-1">Cannot close yet:</p>
                        <ul class="small text-danger mb-0">@foreach($closureBlockers as $b)<li>{{ $b }}</li>@endforeach</ul>
                    @else
                        <form method="POST" action="{{ route('tickets.close', $t) }}" data-confirm="Close this ticket and notify the customer?">@csrf
                            <div class="mb-2"><label class="form-label small">Spare parts consumed</label><input name="spares_consumed" class="form-control form-control-sm"></div>
                            <div class="mb-2"><label class="form-label small">Material return requirement</label><input name="material_return" class="form-control form-control-sm"></div>
                            <div class="row g-2 mb-2"><div class="col-6"><label class="form-label small">DRA reference</label><input name="dra_reference" class="form-control form-control-sm"></div>
                                <div class="col-6"><label class="form-label small">CRM reference</label><input name="crm_reference" class="form-control form-control-sm"></div></div>
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="billing_handover" value="1" id="bh"><label class="form-check-label small" for="bh">Billing handover done</label></div>
                            <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="principal_claim_handover" value="1" id="pc"><label class="form-check-label small" for="pc">Principal company claim handover done</label></div>
                            <div class="mb-2"><label class="form-label small">New business opportunity</label><input name="new_business_opportunity" class="form-control form-control-sm"></div>
                            <div class="mb-2"><label class="form-label small">Next PM due date</label><input type="date" name="pm_due_date" value="{{ $t->pm_due_date?->toDateString() }}" class="form-control form-control-sm"></div>
                            <div class="mb-2"><label class="form-label small">Closure remarks</label><textarea name="closure_remarks" rows="2" class="form-control form-control-sm"></textarea></div>
                            <button class="btn btn-dark w-100"><i class="bi bi-lock"></i> Close ticket</button>
                        </form>
                    @endif
                </div>
            </div>
            @endif
        @endcan

        @can('tickets.reopen')
            @if(in_array($t->status, [\App\Support\TicketStatus::CLOSED, \App\Support\TicketStatus::READY_FOR_CLOSURE, \App\Support\TicketStatus::AWAITING_CUSTOMER_CONFIRMATION]))
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-arrow-counterclockwise"></i> Reopen ticket</div>
                <form method="POST" action="{{ route('tickets.reopen', $t) }}" class="card-body" data-confirm="Reopen this ticket?">@csrf
                    <input name="reason" class="form-control form-control-sm mb-2" placeholder="Reason (mandatory)" required minlength="5"><button class="btn btn-sm btn-outline-danger w-100">Reopen</button>
                </form>
            </div>
            @endif
        @endcan

        <div class="accordion mb-3" id="more">
            @can('tickets.update')@if($t->isOpen())
            <div class="accordion-item"><h2 class="accordion-header"><button class="accordion-button collapsed py-2" data-bs-toggle="collapse" data-bs-target="#edit">Edit site / product / classification</button></h2>
                <div id="edit" class="accordion-collapse collapse" data-bs-parent="#more"><form method="POST" action="{{ route('tickets.details', $t) }}" class="accordion-body small">@csrf @method('PUT')
                    <textarea name="site_address" class="form-control form-control-sm mb-1" rows="2" required>{{ $t->site_address }}</textarea>
                    <div class="row g-1 mb-1"><div class="col-8"><input name="city" value="{{ $t->city }}" class="form-control form-control-sm" required></div><div class="col-4"><input name="pin_code" value="{{ $t->pin_code }}" class="form-control form-control-sm" placeholder="PIN"></div></div>
                    <div class="row g-1 mb-1">
                        <div class="col-6"><input name="product_make" value="{{ $t->product_make }}" class="form-control form-control-sm" placeholder="Make"></div><div class="col-6"><input name="product_model" value="{{ $t->product_model }}" class="form-control form-control-sm" placeholder="Model"></div>
                        <div class="col-6"><input name="product_capacity" value="{{ $t->product_capacity }}" class="form-control form-control-sm" placeholder="Capacity"></div><div class="col-6"><input name="serial_number" value="{{ $t->serial_number }}" class="form-control form-control-sm" placeholder="Serial"></div>
                    </div>
                    <select name="category_id" class="form-select form-select-sm mb-1"><option value="">Category…</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected($t->category_id == $c->id)>{{ $c->name }}</option>@endforeach</select>
                    <select name="coverage_id" class="form-select form-select-sm mb-1"><option value="">Coverage…</option>@foreach($coverages as $c)<option value="{{ $c->id }}" @selected($t->coverage_id == $c->id)>{{ $c->name }}</option>@endforeach</select>
                    <select name="priority_id" class="form-select form-select-sm mb-1">@foreach($priorities as $c)<option value="{{ $c->id }}" @selected($t->priority_id == $c->id)>{{ $c->name }}</option>@endforeach</select>
                    <select name="salesperson_id" class="form-select form-select-sm mb-1"><option value="">Salesperson…</option>@foreach($salespersons as $s)<option value="{{ $s->id }}" @selected($t->salesperson_id == $s->id)>{{ $s->name }}</option>@endforeach</select>
                    <input name="extra_recipients" value="{{ $t->extra_recipients }}" class="form-control form-control-sm mb-1" placeholder="Additional email recipients">
                    <input name="principal_ref" value="{{ $t->principal_ref }}" class="form-control form-control-sm mb-1" placeholder="Principal ref">
                    <input type="date" name="pm_due_date" value="{{ $t->pm_due_date?->toDateString() }}" class="form-control form-control-sm mb-2">
                    <button class="btn btn-sm btn-outline-primary w-100">Save details</button>
                </form></div></div>
            @endif @endcan
            @can('tickets.correct_time')
            <div class="accordion-item"><h2 class="accordion-header"><button class="accordion-button collapsed py-2" data-bs-toggle="collapse" data-bs-target="#corr">Correct request receipt time</button></h2>
                <div id="corr" class="accordion-collapse collapse" data-bs-parent="#more"><form method="POST" action="{{ route('tickets.correctTime', $t) }}" class="accordion-body">@csrf
                    <input type="datetime-local" name="received_at" value="{{ $t->received_at->format('Y-m-d\TH:i') }}" class="form-control form-control-sm mb-1" required>
                    <input name="reason" class="form-control form-control-sm mb-2" placeholder="Reason (audited)" required minlength="5">
                    <button class="btn btn-sm btn-outline-secondary w-100">Save correction</button>
                </form></div></div>
            @endcan
            @can('tickets.cancel')@if($t->isOpen() && $t->status !== \App\Support\TicketStatus::IN_PROGRESS)
            <div class="accordion-item"><h2 class="accordion-header"><button class="accordion-button collapsed py-2 text-danger" data-bs-toggle="collapse" data-bs-target="#cancel">Cancel ticket</button></h2>
                <div id="cancel" class="accordion-collapse collapse" data-bs-parent="#more"><form method="POST" action="{{ route('tickets.cancel', $t) }}" class="accordion-body" data-confirm="Cancel this ticket?">@csrf
                    <input name="reason" class="form-control form-control-sm mb-2" placeholder="Reason (e.g. duplicate of ...)" required minlength="5">
                    <button class="btn btn-sm btn-outline-danger w-100">Cancel ticket</button>
                </form></div></div>
            @endif @endcan
        </div>
    </div>
</div>
@endsection
