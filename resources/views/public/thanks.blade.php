@extends('layouts.public')
@section('title', 'Request Submitted')
@section('content')
<div class="card text-center mt-4">
    <div class="card-body p-4">
        <i class="bi bi-check-circle text-success" style="font-size:3rem"></i>
        <h4 class="mt-2">Service request registered</h4>
        <p class="mb-1">Your ticket number is</p>
        <p class="fs-3 fw-bold text-brand">{{ $ticketNo }}</p>
        <p class="text-muted">A registration receipt has been sent to your email address.<br><strong>Formal service acknowledgement is pending</strong> – our Service Coordinator will review your request and contact you shortly.</p>
        <a href="{{ route('request.create') }}" class="btn btn-outline-secondary">Register another request</a>
    </div>
</div>
@endsection
