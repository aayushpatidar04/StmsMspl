@extends('layouts.public')
@section('title', 'Link unavailable')
@section('width', '440px')
@section('content')
<div class="card mt-4 text-center">
    <div class="card-body p-4">
        <i class="bi bi-shield-x text-secondary" style="font-size:3rem"></i>
        <p class="mt-2 mb-0">{{ $message ?? 'This service ticket link is invalid, expired or has been replaced by a newer link. Please contact your Service Coordinator.' }}</p>
    </div>
</div>
@endsection
