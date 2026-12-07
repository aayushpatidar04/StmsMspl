@extends('layouts.app')
@section('title', 'Permissions')
@section('content')
<h4 class="mb-3">Role Permission Matrix</h4>
<form method="POST" action="{{ route('admin.permissions.update') }}">
    @csrf @method('PUT')
    <div class="card"><div class="table-responsive"><table class="table table-sm mb-0 text-center">
        <thead><tr><th class="text-start">Permission</th>@foreach(config('stms.roles') as $r => $l)<th>{{ $l }}</th>@endforeach</tr></thead>
        <tbody>@foreach(config('stms.abilities') as $a => $label)
            <tr><td class="text-start">{{ $label }}</td>
                @foreach(config('stms.roles') as $r => $l)
                    <td>@if($r === 'system_admin')<i class="bi bi-check-lg text-success"></i>@else<input type="checkbox" class="form-check-input" name="perm[{{ $r }}][]" value="{{ $a }}" @checked(in_array($a, $matrix[$r] ?? []))>@endif</td>
                @endforeach
            </tr>
        @endforeach</tbody>
    </table></div></div>
    <p class="small text-muted mt-2">Branch-wise data restriction applies in addition to these permissions: coordinators and managers see only their assigned branches; Service Head, Service Director and System Administrator see all branches.</p>
    <button class="btn btn-brand">Save permissions</button>
</form>
@endsection
