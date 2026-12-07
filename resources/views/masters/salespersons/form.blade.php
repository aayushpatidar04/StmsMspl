@extends('layouts.app')
@section('title', 'Salesperson')
@section('content')
<h4 class="mb-3">{{ $sp->exists ? 'Edit Salesperson' : 'Add Salesperson' }}</h4>
<form method="POST" action="{{ $sp->exists ? route('masters.salespersons.update', $sp) : route('masters.salespersons.store') }}" class="card card-body">
    @csrf @if($sp->exists) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-md-2"><label class="form-label req">Employee code</label><input name="code" value="{{ old('code', $sp->code) }}" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label req">Name</label><input name="name" value="{{ old('name', $sp->name) }}" class="form-control" required></div>
        <div class="col-md-3"><label class="form-label req">Email</label><input type="email" name="email" value="{{ old('email', $sp->email) }}" class="form-control" required></div>
        <div class="col-md-3"><label class="form-label">Mobile</label><input name="mobile" value="{{ old('mobile', $sp->mobile) }}" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Branch</label><select name="branch_id" class="form-select"><option value="">—</option>@foreach($branches as $b)<option value="{{ $b->id }}" @selected(old('branch_id', $sp->branch_id) == $b->id)>{{ $b->name }}</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label">Reporting manager name</label><input name="reporting_manager_name" value="{{ old('reporting_manager_name', $sp->reporting_manager_name) }}" class="form-control"></div>
        <div class="col-md-4"><label class="form-label">Reporting manager email</label><input type="email" name="reporting_manager_email" value="{{ old('reporting_manager_email', $sp->reporting_manager_email) }}" class="form-control"></div>
        <div class="col-12 d-flex flex-wrap gap-4">
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="notify_ticket_updates" value="1" id="n1" @checked(old('notify_ticket_updates', $sp->notify_ticket_updates))><label class="form-check-label" for="n1">Service ticket email notifications</label></div>
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="receive_summary" value="1" id="n2" @checked(old('receive_summary', $sp->receive_summary))><label class="form-check-label" for="n2">Dashboard summary emails</label></div>
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="n3" @checked(old('is_active', $sp->is_active))><label class="form-check-label" for="n3">Active</label></div>
        </div>
    </div>
    <div class="mt-3"><button class="btn btn-brand">Save</button> <a href="{{ route('masters.salespersons.index') }}" class="btn btn-light">Cancel</a></div>
</form>
@endsection
