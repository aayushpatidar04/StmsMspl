@extends('layouts.app')
@section('title', $title)
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <ul class="nav nav-pills">
        @foreach(['audit' => 'Audit Log', 'logins' => 'Login History', 'integrations' => 'Integration Log'] as $k => $l)<li class="nav-item"><a class="nav-link {{ $type === $k ? 'active' : '' }}" href="{{ route('admin.logs.index', $k) }}">{{ $l }}</a></li>@endforeach
    </ul>
    <form><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search"></form>
</div>
<div class="card"><div class="table-responsive"><table class="table table-sm mb-0 small">
    <thead><tr>@foreach($cols as $l)<th>{{ $l }}</th>@endforeach</tr></thead>
    <tbody>@foreach($rows as $r)
        <tr>@foreach($cols as $k => $l)
            <td>@if($k === 'created_at'){{ fmt_dt($r->created_at) }}
                @elseif($k === 'success'){!! $r->success ? '<span class="text-success">Yes</span>' : '<span class="text-danger">No</span>' !!}
                @elseif($k === 'changes')<code class="small">{{ \Illuminate\Support\Str::limit(json_encode(['old' => $r->old_values, 'new' => $r->new_values]), 200) }}</code>
                @else{{ \Illuminate\Support\Str::limit((string) $r->{$k}, 120) }}@endif</td>
        @endforeach</tr>
    @endforeach</tbody>
</table></div><div class="card-footer bg-white">{{ $rows->links() }}</div></div>
@endsection
