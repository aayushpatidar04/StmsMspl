@extends('layouts.app')
@section('title', 'Engineer')
@section('content')
<h4 class="mb-3">{{ $engineer->exists ? 'Edit Engineer' : 'Add Engineer' }}</h4>
<form method="POST" action="{{ $engineer->exists ? route('masters.engineers.update', $engineer) : route('masters.engineers.store') }}" class="card card-body">
    @csrf @if($engineer->exists) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-md-2"><label class="form-label req">Code</label><input name="code" value="{{ old('code', $engineer->code) }}" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label req">Name</label><input name="name" value="{{ old('name', $engineer->name) }}" class="form-control" required></div>
        <div class="col-md-3"><label class="form-label req">Mobile</label><input name="mobile" value="{{ old('mobile', $engineer->mobile) }}" class="form-control" required></div>
        <div class="col-md-3"><label class="form-label">WhatsApp number</label><input name="whatsapp" value="{{ old('whatsapp', $engineer->whatsapp) }}" class="form-control" placeholder="if different from mobile"></div>
        <div class="col-md-4"><label class="form-label">Email</label><input type="email" name="email" value="{{ old('email', $engineer->email) }}" class="form-control"></div>
        <div class="col-md-4"><label class="form-label req">Branch</label><select name="branch_id" class="form-select" required><option value="">Select…</option>@foreach($branches as $b)<option value="{{ $b->id }}" @selected(old('branch_id', $engineer->branch_id) == $b->id)>{{ $b->name }}</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label">Reporting manager</label><select name="reporting_manager_id" class="form-select"><option value="">—</option>@foreach($managers as $m)<option value="{{ $m->id }}" @selected(old('reporting_manager_id', $engineer->reporting_manager_id) == $m->id)>{{ $m->name }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label">Technical skills</label><input name="skills" value="{{ old('skills', $engineer->skills) }}" class="form-control" placeholder="e.g. UPS, Battery, Inverter"></div>
        <div class="col-md-3"><label class="form-label req">Availability</label><select name="availability" class="form-select">@foreach(\App\Models\Engineer::AVAILABILITY as $k => $v)<option value="{{ $k }}" @selected(old('availability', $engineer->availability) === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="col-md-3 d-flex align-items-end"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="act" @checked(old('is_active', $engineer->is_active))><label class="form-check-label" for="act">Active</label></div></div>
    </div>
    <div class="mt-3"><button class="btn btn-brand">Save</button> <a href="{{ route('masters.engineers.index') }}" class="btn btn-light">Cancel</a></div>
</form>
@endsection
