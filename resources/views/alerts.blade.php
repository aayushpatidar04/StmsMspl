@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h4 class="mb-0">Dashboard Notifications</h4>
    <form method="POST" action="{{ route('alerts.readAll') }}">@csrf<button class="btn btn-sm btn-outline-secondary">Mark all read</button></form></div>
<div class="list-group">
    @forelse($alerts as $a)
        <a href="{{ route('alerts.open', $a) }}" class="list-group-item list-group-item-action {{ $a->read_at ? '' : 'fw-semibold' }}">
            <div class="d-flex justify-content-between"><span><i class="bi bi-circle-fill text-{{ $a->level }} small"></i> {{ $a->title }}</span><span class="small text-muted">{{ fmt_dt($a->created_at) }}</span></div>
            @if($a->body)<div class="small text-muted fw-normal">{{ $a->body }}</div>@endif
        </a>
    @empty
        <div class="list-group-item text-muted">No notifications.</div>
    @endforelse
</div>
<div class="mt-3">{{ $alerts->links() }}</div>
@endsection
