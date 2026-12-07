@extends('layouts.app')
@section('title', $branch->exists ? 'Edit Branch' : 'Add Branch')
@section('content')
<h4 class="mb-3">{{ $branch->exists ? 'Edit Branch – '.$branch->name : 'Add Branch' }}</h4>
<form method="POST" action="{{ $branch->exists ? route('masters.branches.update', $branch) : route('masters.branches.store') }}">
    @csrf @if($branch->exists) @method('PUT') @endif
    <div class="card mb-3"><div class="card-header">Branch details</div><div class="card-body row g-3">
        <div class="col-md-2"><label class="form-label req">Code</label><input name="code" value="{{ old('code', $branch->code) }}" class="form-control text-uppercase" maxlength="10" required><div class="form-text">Used in ticket no., e.g. MUM</div></div>
        <div class="col-md-4"><label class="form-label req">Name</label><input name="name" value="{{ old('name', $branch->name) }}" class="form-control" required></div>
        <div class="col-md-3"><label class="form-label">Phone</label><input name="phone" value="{{ old('phone', $branch->phone) }}" class="form-control"></div>
        <div class="col-md-3"><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email', $branch->email) }}" class="form-control"></div>
        <div class="col-12"><label class="form-label">Address</label><textarea name="address" rows="2" class="form-control">{{ old('address', $branch->address) }}</textarea></div>
        <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="act" @checked(old('is_active', $branch->is_active))><label class="form-check-label" for="act">Active</label></div></div>
    </div></div>

    <div class="card mb-3"><div class="card-header">Responsible persons &amp; escalation authorities</div><div class="card-body row g-3">
        @foreach(['coordinator_id' => 'Service Coordinator (Level 1)', 'manager_id' => 'Service Manager (Level 2)', 'head_id' => 'Service Head (Level 3)', 'director_id' => 'Service Director (Level 4)', 'alt_manager_id' => 'Alternate Level 2', 'alt_head_id' => 'Alternate Level 3', 'alt_director_id' => 'Alternate Level 4'] as $f => $l)
            <div class="col-md-3"><label class="form-label">{{ $l }}</label><select name="{{ $f }}" class="form-select"><option value="">—</option>@foreach($users as $u)<option value="{{ $u->id }}" @selected(old($f, $branch->{$f}) == $u->id)>{{ $u->name }} ({{ $u->role_label }})</option>@endforeach</select></div>
        @endforeach
        <div class="col-md-12"><label class="form-label">Users with access to this branch (coordinators / managers)</label>
            <select name="users[]" class="form-select" multiple size="5">@foreach($users->whereIn('role', ['service_coordinator', 'service_manager']) as $u)<option value="{{ $u->id }}" @selected(in_array($u->id, old('users', $branch->exists ? $branch->users->pluck('id')->all() : [])))>{{ $u->name }} ({{ $u->role_label }})</option>@endforeach</select>
            <div class="form-text">Hold Ctrl / Cmd to select several. Service Head, Director and Administrator always see all branches.</div></div>
        <div class="col-12"><label class="form-label">Escalation timelines (working hours) – leave blank to use company default ({{ implode(' / ', setting('escalation_hours') ?: config('stms.defaults.escalation_hours')) }})</label>
            <div class="row g-2">@foreach([2, 3, 4] as $lvl)<div class="col-md-2"><div class="input-group input-group-sm"><span class="input-group-text">L{{ $lvl }}</span><input type="number" step="0.25" name="escalation[{{ $lvl }}]" value="{{ old('escalation.'.$lvl, $esc[$lvl] ?? '') }}" class="form-control"></div></div>@endforeach</div></div>
    </div></div>

    <div class="card mb-3"><div class="card-header">Official working days &amp; hours</div><div class="card-body">
        <table class="table table-sm w-auto"><thead><tr><th>Day</th><th>Working</th><th>Start</th><th>End</th></tr></thead><tbody>
        @foreach($schedules as $d => $s)
            <tr><td>{{ \App\Models\WorkingSchedule::DAYS[$d] }}</td>
                <td><input type="checkbox" class="form-check-input" name="schedule[{{ $d }}][is_working]" value="1" @checked(old("schedule.$d.is_working", $s->is_working))></td>
                <td><input type="time" name="schedule[{{ $d }}][start_time]" value="{{ old("schedule.$d.start_time", substr((string) $s->start_time, 0, 5)) }}" class="form-control form-control-sm"></td>
                <td><input type="time" name="schedule[{{ $d }}][end_time]" value="{{ old("schedule.$d.end_time", substr((string) $s->end_time, 0, 5)) }}" class="form-control form-control-sm"></td></tr>
        @endforeach
        </tbody></table>
        <div class="form-text">Unticked days are weekly holidays. Use a shorter end time for regular half days. Declared holidays, special half days and special working days are managed in the <a href="{{ route('masters.holidays.index') }}">Holiday Calendar</a>.</div>
    </div></div>
    <button class="btn btn-brand">Save</button> <a href="{{ route('masters.branches.index') }}" class="btn btn-light">Cancel</a>
</form>
@endsection
