@extends('layouts.public')
@section('title', 'Register Service Request')
@section('content')
<h4 class="mb-1">Register a Service Request</h4>
<p class="text-muted">No login required. You will receive a ticket number and an email receipt. Fields marked <span class="text-danger">*</span> are mandatory.</p>
<p class="small"><a href="{{ route('sales.request.create') }}">Sales team: register with full internal fields →</a></p>
<form method="POST" action="{{ route('request.store') }}" enctype="multipart/form-data">
    @csrf
    <input type="hidden" name="form_token" value="{{ $formToken }}">
    {{-- Honeypot field: hidden from people, bots fill it --}}
    <div style="position:absolute;left:-5000px" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
    @include('tickets._fields', ['internal' => false])
    <button class="btn btn-brand btn-lg w-100 mb-4"><i class="bi bi-send"></i> Submit Service Request</button>
</form>
@endsection
