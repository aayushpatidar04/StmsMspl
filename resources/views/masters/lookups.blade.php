@extends('layouts.app')
@section('title', $title)
@section('content')
<h4 class="mb-3">Configuration Lists</h4>
<ul class="nav nav-tabs mb-3">
    @foreach(config('stms.lookup_types') as $k => $l)<li class="nav-item"><a class="nav-link {{ $type === $k ? 'active' : '' }}" href="{{ route('masters.lookups.index', $k) }}">{{ $l }}</a></li>@endforeach
</ul>
<div class="card mb-3"><div class="table-responsive"><table class="table table-sm mb-0 align-middle">
    <thead><tr><th>Code</th><th>Name</th><th>Sort</th>@if($type === 'priority')<th>Colour</th>@endif @if($type === 'category')<th>Requires site visit</th>@endif<th>Active</th><th></th></tr></thead>
    <tbody>@foreach($items as $i)
        @php($f = 'lk'.$i->id)
        <tr>
            <td class="small text-muted">{{ $i->code }}</td>
            <td><input form="{{ $f }}" name="name" value="{{ $i->name }}" class="form-control form-control-sm" required></td>
            <td style="width:90px"><input form="{{ $f }}" type="number" name="sort_order" value="{{ $i->sort_order }}" class="form-control form-control-sm"></td>
            @if($type === 'priority')<td style="width:140px"><select form="{{ $f }}" name="color" class="form-select form-select-sm">@foreach(['danger','warning','primary','info','secondary','success'] as $c)<option @selected($i->color === $c)>{{ $c }}</option>@endforeach</select></td>@endif
            @if($type === 'category')<td><input form="{{ $f }}" type="checkbox" class="form-check-input" name="requires_site_visit" value="1" @checked($i->requires_site_visit)></td>@endif
            <td><input form="{{ $f }}" type="checkbox" class="form-check-input" name="is_active" value="1" @checked($i->is_active)></td>
            <td><form id="{{ $f }}" method="POST" action="{{ route('masters.lookups.update', $i) }}">@csrf @method('PUT')
                @if($type !== 'category')<input type="hidden" name="requires_site_visit" value="1">@endif
                <button class="btn btn-sm btn-outline-primary">Save</button></form></td>
        </tr>
    @endforeach</tbody>
</table></div></div>
<form method="POST" action="{{ route('masters.lookups.store', $type) }}" class="card card-body">@csrf
    <div class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label small">New {{ strtolower($title) }}</label><input name="name" class="form-control form-control-sm" required></div>
        <div class="col-md-3"><label class="form-label small">Code (optional)</label><input name="code" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="form-label small">Sort</label><input type="number" name="sort_order" class="form-control form-control-sm"></div>
        @if($type === 'category')<div class="col-md-2"><div class="form-check"><input type="checkbox" class="form-check-input" name="requires_site_visit" value="1" checked id="rsv"><label for="rsv" class="form-check-label small">Requires site visit</label></div></div>@endif
        <div class="col-auto"><button class="btn btn-sm btn-brand">Add</button></div>
    </div>
</form>
@endsection
