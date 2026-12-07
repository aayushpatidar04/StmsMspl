@extends('layouts.app')
@section('title', 'Field Service Reports')
@section('content')
<h4 class="mb-3">Field Service Reports</h4>
<ul class="nav nav-tabs mb-3">
    @foreach(['submitted' => 'Awaiting verification', 'awaited' => 'Visit ended – FSR not submitted', 'rejected' => 'Rejected', 'verified' => 'Verified'] as $k => $l)
        <li class="nav-item"><a class="nav-link {{ $status === $k ? 'active' : '' }}" href="{{ route('fsr.index', ['status' => $k]) }}">{{ $l }}</a></li>
    @endforeach
</ul>
<div class="row g-3">
@forelse($visits as $v)
    <div class="col-md-6 col-xl-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between"><a href="{{ route('tickets.show', $v->service_ticket_id) }}" class="fw-semibold">{{ $v->ticket->ticket_no }}</a><span class="small text-muted">Visit #{{ $v->visit_no }}</span></div>
                <div class="small">{{ $v->ticket->customer_name }} · {{ $v->engineer->name }}</div>
                <div class="small text-muted">Ended {{ fmt_dt($v->ended_at) }} · {{ $v->outcomeLabel() }}</div>
                <div class="d-flex flex-wrap gap-1 my-2">
                    @foreach($v->fsrs->where('status', '!=', 'superseded') as $f)
                        <a href="{{ route('files.fsr', $f) }}" target="_blank" class="border rounded p-1 small text-center text-decoration-none {{ $f->status === 'rejected' ? 'opacity-50' : '' }}">
                            @if($f->isImage())<img src="{{ route('files.fsr', $f) }}" style="height:60px">@else<i class="bi bi-file-earmark-pdf fs-3"></i>@endif<div>v{{ $f->version }}</div>
                        </a>
                    @endforeach
                </div>
                @if($status === 'submitted')
                    @can('fsr.verify')
                    <form method="POST" action="{{ route('fsr.verify', $v) }}" class="mb-1">@csrf
                        <div class="form-check small"><input class="form-check-input" type="checkbox" name="readable" value="1" id="r{{ $v->id }}" required><label class="form-check-label" for="r{{ $v->id }}">Readable &amp; complete</label></div>
                        <button class="btn btn-sm btn-success">Verify</button>
                    </form>
                    <form method="POST" action="{{ route('fsr.reject', $v) }}" class="input-group input-group-sm">@csrf
                        <input name="remarks" class="form-control" placeholder="Rejection remarks" required minlength="5"><button class="btn btn-outline-danger">Reject</button>
                    </form>
                    @endcan
                @endif
                @foreach($v->fsrs->whereIn('status', ['verified', 'rejected'])->unique('version') as $f)
                    <div class="small text-muted">v{{ $f->version }} {{ $f->status }} by {{ $f->reviewer?->name }} – {{ $f->review_remarks }}</div>
                @endforeach
            </div>
        </div>
    </div>
@empty
    <div class="col-12 text-muted">Nothing here.</div>
@endforelse
</div>
<div class="mt-3">{{ $visits->links() }}</div>
@endsection
