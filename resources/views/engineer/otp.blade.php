@extends('layouts.public')
@section('title', 'Verify – '.$tok->ticket->ticket_no)
@section('width', '440px')
@section('content')
<div class="card mt-3">
    <div class="card-body p-4">
        <h5>Service ticket {{ $tok->ticket->ticket_no }}</h5>
        <p class="text-muted small">Hello {{ $tok->engineer->name }}. For security, confirm your identity with a one-time code sent to your registered WhatsApp number{{ $tok->engineer->email ? ' and email' : '' }}.</p>
        <form method="POST" action="{{ route('engineer.otp.send', $token) }}" class="mb-3">@csrf
            <button class="btn btn-outline-primary w-100"><i class="bi bi-whatsapp"></i> {{ session('otp_sent') ? 'Resend code' : 'Send verification code' }}</button>
        </form>
        <form method="POST" action="{{ route('engineer.otp.verify', $token) }}">@csrf
            <label class="form-label">Enter 6-digit code</label>
            <input name="otp" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code" class="form-control form-control-lg text-center mb-3" required autofocus>
            <button class="btn btn-brand w-100 btn-lg">Verify &amp; open ticket</button>
        </form>
    </div>
</div>
@endsection
