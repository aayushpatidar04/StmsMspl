@extends('layouts.app')
@section('title', 'Sales Email Schedule')
@section('content')
<h4 class="mb-3">{{ $s->exists ? 'Edit' : 'Add' }} Sales Summary Schedule</h4>
<form method="POST" action="{{ $s->exists ? route('admin.schedules.update', $s) : route('admin.schedules.store') }}" class="card card-body">
    @csrf @if($s->exists) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-md-4"><label class="form-label req">Name</label><input name="name" value="{{ old('name', $s->name) }}" class="form-control" required></div>
        <div class="col-md-2"><label class="form-label">Frequency</label><select name="frequency" class="form-select">@foreach(['daily','weekly','monthly'] as $f)<option value="{{ $f }}" @selected(old('frequency', $s->frequency) === $f)>{{ ucfirst($f) }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label">Time</label><input type="time" name="send_time" value="{{ old('send_time', substr((string) $s->send_time, 0, 5)) }}" class="form-control" required></div>
        <div class="col-md-2"><label class="form-label">Weekday (weekly)</label><select name="weekday" class="form-select"><option value="">—</option>@foreach(\App\Models\WorkingSchedule::DAYS as $i => $d)<option value="{{ $i }}" @selected((string) old('weekday', $s->weekday) === (string) $i)>{{ $d }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label">Day of month</label><input type="number" min="1" max="31" name="month_day" value="{{ old('month_day', $s->month_day) }}" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Branch</label><select name="branch_id" class="form-select"><option value="">All branches</option>@foreach($branches as $b)<option value="{{ $b->id }}" @selected(old('branch_id', $s->branch_id) == $b->id)>{{ $b->name }}</option>@endforeach</select></div>
        <div class="col-md-8"><label class="form-label">Additional recipients (receive the branch-wide salesperson-linked summary)</label><input name="extra_recipients" value="{{ old('extra_recipients', $s->extra_recipients) }}" class="form-control" placeholder="comma-separated emails"></div>
        <div class="col-12 d-flex flex-wrap gap-4">
            @foreach(['send_to_salespersons' => 'Send to each salesperson (own tickets only)', 'send_to_managers' => 'Send to reporting managers (team tickets)', 'attach_excel' => 'Attach Excel report', 'is_active' => 'Active'] as $f => $l)
                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="{{ $f }}" value="1" id="{{ $f }}" @checked(old($f, $s->{$f}))><label class="form-check-label" for="{{ $f }}">{{ $l }}</label></div>
            @endforeach
        </div>
    </div>
    <div class="mt-3"><button class="btn btn-brand">Save</button> <a href="{{ route('admin.schedules.index') }}" class="btn btn-light">Cancel</a></div>
</form>
@endsection
