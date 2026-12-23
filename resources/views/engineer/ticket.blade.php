@extends('layouts.public')
@section('title', $ticket->ticket_no)
@section('width', '640px')
@section('content')
@php($coord = $ticket->branch->coordinator)
<div class="d-flex justify-content-between align-items-center mb-2">
    <h5 class="mb-0">{{ $ticket->ticket_no }}</h5>
    <span class="badge bg-{{ $ticket->priority?->color ?: 'secondary' }}">{{ $ticket->priority?->name }}</span>
</div>
<div class="small text-muted mb-3">{!! \App\Support\TicketStatus::badge($ticket->status) !!} · Visit stage: <strong>{{ str_replace('_', ' ', $stage) }}</strong></div>

<div class="card mb-3">
    <div class="card-body">
        <h6 class="mb-1">{{ $ticket->customer_name }}</h6>
        <div>{{ $ticket->contact_person }} · <a href="tel:{{ $ticket->contact_number }}" class="btn btn-sm btn-success py-0"><i class="bi bi-telephone"></i> {{ $ticket->contact_number }}</a></div>
        <div class="mt-2">{{ $ticket->site_address }}, {{ $ticket->city }} {{ $ticket->pin_code }}</div>
        <a href="{{ $ticket->mapsUrl() }}" target="_blank" class="btn btn-sm btn-outline-primary mt-2"><i class="bi bi-sign-turn-right"></i> Navigate with Google Maps</a>
        <hr>
        <dl class="dl-grid small mb-0" style="grid-template-columns:120px 1fr">
            <dt>Products</dt><dd class="mb-0">
                @forelse($ticket->products as $product)
                    <div>{{ $product->summary() ?: 'Product details not provided' }}@if($product->serial_number) · S/N {{ $product->serial_number }}@endif</div>
                @empty
                    {{ $ticket->productSummary() }}@if($ticket->serial_number) · S/N {{ $ticket->serial_number }}@endif
                @endforelse
            </dd>
            <dt>Warranty / AMC</dt><dd class="mb-0">{{ $ticket->coverage?->name ?? '—' }}</dd>
            <dt>Category</dt><dd class="mb-0">{{ $ticket->category?->name ?? '—' }}</dd>
            <dt>Scheduled</dt><dd class="mb-0 fw-semibold">{{ fmt_dt($asg->plannedAt()) }}</dd>
            @if($asg->supportEngineer)<dt>Support engineer</dt><dd class="mb-0">{{ $asg->supportEngineer->name }}</dd>@endif
            <dt>Coordinator</dt><dd class="mb-0">{{ $coord?->name }} @if($coord?->mobile)<a href="tel:{{ $coord->mobile }}">{{ $coord->mobile }}</a>@endif</dd>
        </dl>
        <div class="p-2 bg-light rounded mt-2"><span class="small text-muted">Complaint</span><div style="white-space:pre-line">{{ $ticket->problem_description }}</div></div>
        @if($asg->instructions)<div class="p-2 bg-warning-subtle rounded mt-2"><span class="small text-muted">Special instructions</span><div>{{ $asg->instructions }}</div></div>@endif
        @if($asg->tools_spares)<div class="small mt-2"><strong>Tools / spares:</strong> {{ $asg->tools_spares }}</div>@endif
        @if($ticket->attachments->isNotEmpty())
            <div class="small mt-2"><strong>Documents:</strong>
                @foreach($ticket->attachments as $a)<a href="{{ route('engineer.file', [$token, 'attachment', $a->id]) }}" target="_blank" class="d-block"><i class="bi bi-paperclip"></i> {{ $a->original_name }}</a>@endforeach
            </div>
        @endif
    </div>
</div>

{{-- ===== Stage-based actions ===== --}}
@if($stage === 'awaiting_acceptance')
    <form method="POST" action="{{ route('engineer.accept', $token) }}" class="mb-2">@csrf<button class="btn btn-success btn-lg w-100"><i class="bi bi-check-circle"></i> Accept Service Call</button></form>
    <button class="btn btn-outline-danger w-100 mb-3" data-bs-toggle="collapse" data-bs-target="#declineBox">Unable to Accept</button>
    <form method="POST" action="{{ route('engineer.decline', $token) }}" class="collapse card card-body mb-3" id="declineBox">@csrf
        <textarea name="reason" class="form-control mb-2" rows="2" placeholder="Reason (required)" required minlength="5"></textarea>
        <button class="btn btn-danger">Submit</button>
    </form>
@endif

@if($stage === 'accepted')
    @if(! $visit?->travel_started_at)
        <form method="POST" action="{{ route('engineer.travel', $token) }}" class="mb-2">@csrf<button class="btn btn-outline-primary w-100"><i class="bi bi-car-front"></i> Start Travel (optional)</button></form>
    @else
        <div class="alert alert-info py-2 small">Travel started {{ fmt_dt($visit->travel_started_at) }}</div>
    @endif
    <form method="POST" action="{{ route('engineer.start', $token) }}" class="mb-3 geo-form">@csrf
        <input type="hidden" name="lat"><input type="hidden" name="lng">
        <button class="btn btn-primary btn-lg w-100"><i class="bi bi-play-circle"></i> Start Service Call (at site)</button>
        <div class="form-text text-center">Location is shared only if you allow it. It is optional.</div>
    </form>
@endif

@if(in_array($stage, ['in_progress', 'ended', 'fsr_rejected']))
    @if($stage === 'in_progress')
        <div class="alert alert-primary py-2 small">Service started {{ fmt_dt($visit->started_at) }}</div>
        <div class="row g-2 mb-3">
            <div class="col-6"><button class="btn btn-outline-secondary w-100" data-bs-toggle="collapse" data-bs-target="#updBox"><i class="bi bi-chat-left-text"></i> Update Status</button></div>
            <div class="col-6"><button class="btn btn-outline-warning w-100" data-bs-toggle="collapse" data-bs-target="#supBox"><i class="bi bi-life-preserver"></i> Technical Support</button></div>
        </div>
        <form method="POST" action="{{ route('engineer.update', $token) }}" class="collapse card card-body mb-3" id="updBox">@csrf
            <textarea name="note" class="form-control mb-2" rows="2" placeholder="Current status / progress" required></textarea><button class="btn btn-secondary">Send update</button>
        </form>
        <form method="POST" action="{{ route('engineer.support', $token) }}" class="collapse card card-body mb-3" id="supBox">@csrf
            <textarea name="note" class="form-control mb-2" rows="2" placeholder="What support do you need?" required></textarea><button class="btn btn-warning">Request support</button>
        </form>
    @endif
    @if($stage === 'fsr_rejected')
        <div class="alert alert-danger small">The FSR was rejected: <strong>{{ $visit->fsrs->where('status', 'rejected')->last()?->review_remarks }}</strong>. Please upload a clear, complete FSR and resubmit.</div>
    @endif

    {{-- FSR upload / camera capture --}}
    <div class="card mb-3">
        <div class="card-header">Field Service Report (manual MSPL FSR)</div>
        <div class="card-body">
            @php($pages = $visit->fsrs->where('status', 'submitted'))
            @if($pages->isNotEmpty())
                <div class="d-flex flex-wrap gap-2 mb-2">
                    @foreach($pages as $f)
                        <div class="border rounded p-1 text-center small">
                            @if($f->isImage())<img src="{{ route('engineer.file', [$token, 'fsr', $f->id]) }}" style="height:80px">@else<i class="bi bi-file-earmark-pdf fs-2"></i>@endif
                            <form method="POST" action="{{ route('engineer.fsr.remove', [$token, $f->id]) }}">@csrf<button class="btn btn-link btn-sm text-danger p-0">Remove</button></form>
                        </div>
                    @endforeach
                </div>
            @endif
            <div class="row g-2">
                <div class="col-6"><label class="btn btn-outline-primary w-100"><i class="bi bi-camera"></i> Capture FSR Photo<input type="file" accept="image/*" capture="environment" class="d-none" id="camInput"></label></div>
                <div class="col-6"><label class="btn btn-outline-secondary w-100"><i class="bi bi-upload"></i> Upload FSR File<input type="file" accept=".pdf,.jpg,.jpeg,.png" multiple class="d-none" id="fileInput"></label></div>
            </div>
            <div id="preview" class="d-flex flex-wrap gap-2 mt-2"></div>
            <button id="uploadBtn" class="btn btn-primary w-100 mt-2 d-none"><i class="bi bi-cloud-upload"></i> Upload <span id="pageCount"></span> page(s)</button>
            <div id="uploadMsg" class="small mt-2"></div>
            <div class="form-text">Capture each page separately; preview and retake before uploading. Max {{ $maxMb }} MB per file. Photos are compressed automatically.</div>
        </div>
    </div>

    @if($stage === 'in_progress')
        <button class="btn btn-dark btn-lg w-100 mb-2" data-bs-toggle="collapse" data-bs-target="#endBox"><i class="bi bi-stop-circle"></i> End Service Call</button>
        <form method="POST" action="{{ route('engineer.end', $token) }}" class="collapse card card-body mb-3 geo-form" id="endBox">@csrf
            <input type="hidden" name="lat"><input type="hidden" name="lng">
            <label class="form-label">Service outcome</label>
            <select name="outcome" id="outcome" class="form-select mb-2" required>
                @foreach(config('stms.visit_outcomes') as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
            </select>
            <div id="pendingFields" class="d-none">
                <label class="form-label">Pending reason</label>
                <select name="pending_reason_id" class="form-select mb-2"><option value="">Select…</option>@foreach($pendingReasons as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select>
            </div>
            <textarea name="remarks" class="form-control mb-2" rows="2" placeholder="Remarks / next action required (details are in your manual FSR)"></textarea>
            <button class="btn btn-dark">Confirm End Service Call</button>
        </form>
    @else
        <div class="alert alert-secondary py-2 small">Service ended {{ fmt_dt($visit->ended_at) }} · Outcome: {{ $visit->outcomeLabel() }}</div>
        <form method="POST" action="{{ route('engineer.submit', $token) }}" class="mb-3">@csrf
            <button class="btn btn-success btn-lg w-100" @disabled($pages->isEmpty())><i class="bi bi-send-check"></i> {{ $stage === 'fsr_rejected' ? 'Resubmit FSR' : 'Submit Service Visit' }}</button>
            @if($pages->isEmpty())<div class="form-text text-center text-danger">Upload or capture the FSR to enable submission.</div>@endif
        </form>
    @endif
@endif

@if($stage === 'submitted')
    <div class="alert alert-success"><i class="bi bi-check-circle"></i> Visit submitted {{ fmt_dt($visit->submitted_at) }}. FSR status: <strong>{{ ucfirst($visit->fsr_status) }}</strong>. Thank you.</div>
@endif
@if($stage === 'closed')
    <div class="alert alert-secondary">This assignment is no longer active.</div>
@endif
@endsection

@push('scripts')
<script>
(() => {
    const csrf = document.querySelector('meta[name=csrf-token]').content;
    // Optional location capture – never blocks the action if permission is denied
    document.querySelectorAll('.geo-form').forEach(form => form.addEventListener('submit', e => {
        if (form.dataset.geoDone || !navigator.geolocation) return;
        e.preventDefault();
        const go = () => { form.dataset.geoDone = 1; form.submit(); };
        navigator.geolocation.getCurrentPosition(p => {
            form.lat.value = p.coords.latitude.toFixed(7); form.lng.value = p.coords.longitude.toFixed(7); go();
        }, go, { timeout: 8000, maximumAge: 60000 });
    }));
    const outcome = document.getElementById('outcome');
    if (outcome) {
        const t = () => document.getElementById('pendingFields').classList.toggle('d-none', outcome.value === 'resolved');
        outcome.addEventListener('change', t); t();
    }

    // FSR capture: preview, retake (remove), compress, upload with retry
    const files = [];
    const preview = document.getElementById('preview'), btn = document.getElementById('uploadBtn'), msg = document.getElementById('uploadMsg');
    if (!preview) return;
    const MAX = {{ $maxMb }} * 1024 * 1024;
    const compress = file => new Promise(resolve => {
        if (!file.type.startsWith('image/')) return resolve(file);
        const img = new Image();
        img.onload = () => {
            const scale = Math.min(1, 2000 / Math.max(img.width, img.height));
            const c = document.createElement('canvas'); c.width = img.width * scale; c.height = img.height * scale;
            c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
            c.toBlob(b => resolve(new File([b], (file.name || 'fsr').replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' })), 'image/jpeg', 0.8);
            URL.revokeObjectURL(img.src);
        };
        img.onerror = () => resolve(file);
        img.src = URL.createObjectURL(file);
    });
    const render = () => {
        preview.innerHTML = '';
        files.forEach((f, i) => {
            const box = document.createElement('div'); box.className = 'border rounded p-1 text-center small';
            if (f.file.type.startsWith('image/')) { const im = document.createElement('img'); im.src = URL.createObjectURL(f.file); im.style.height = '80px'; box.appendChild(im); }
            else { box.innerHTML = '<i class="bi bi-file-earmark-pdf fs-2"></i>'; }
            const rm = document.createElement('button'); rm.type = 'button'; rm.className = 'btn btn-link btn-sm text-danger p-0 d-block mx-auto'; rm.textContent = 'Retake / remove';
            rm.onclick = () => { files.splice(i, 1); render(); };
            box.appendChild(rm); preview.appendChild(box);
        });
        btn.classList.toggle('d-none', files.length === 0);
        document.getElementById('pageCount').textContent = files.length;
    };
    const add = async (list, source) => {
        for (const raw of list) {
            const f = await compress(raw);
            if (f.size > MAX) { msg.className = 'small mt-2 text-danger'; msg.textContent = `${raw.name} is larger than {{ $maxMb }} MB.`; continue; }
            files.push({ file: f, source });
        }
        render();
    };
    document.getElementById('camInput').addEventListener('change', e => { add(e.target.files, 'camera'); e.target.value = ''; });
    document.getElementById('fileInput').addEventListener('change', e => { add(e.target.files, 'upload'); e.target.value = ''; });
    btn.addEventListener('click', async () => {
        btn.disabled = true;
        let uploaded = 0, failed = 0;
        const total = files.length;
        for (const f of files) {
            const fd = new FormData();
            fd.append('files[]', f.file);
            fd.append('source', f.source);
            let ok = false;
            for (let attempt = 1; attempt <= 3; attempt++) {
                msg.className = 'small mt-2 text-muted'; msg.textContent = `Uploading ${uploaded + 1} of ${total}… (attempt ${attempt})`;
                try {
                    const r = await fetch('{{ route('engineer.fsr.upload', $token) }}', { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' } });
                    const j = await r.json().catch(() => ({}));
                    if (r.ok) { ok = true; msg.className = 'small mt-2 text-success'; msg.textContent = j.message || 'Uploaded'; break; }
                    if (r.status === 422) { msg.className = 'small mt-2 text-danger'; msg.textContent = j.message || 'Upload rejected'; failed++; break; }
                } catch (e) { /* network error – retry */ }
                await new Promise(res => setTimeout(res, 2000 * attempt));
            }
            if (ok) uploaded++;
            else if (!failed) failed++;
        }
        if (failed === 0) { msg.className = 'small mt-2 text-success'; msg.textContent = `${uploaded} page(s) uploaded.`; setTimeout(() => location.reload(), 600); }
        else { msg.className = 'small mt-2 text-danger'; msg.textContent = `${uploaded} uploaded, ${failed} failed. Check your network and tap Upload again.`; btn.disabled = false; }
    });
})();
</script>
@endpush
