@extends('layouts.public')
@section('title', 'Register Service Request (Sales)')
@section('content')
<h4 class="mb-1">Register a Service Request (Sales Team)</h4>
<p class="text-muted">No login required. All internal fields available. You will receive a ticket number and an email receipt. Fields marked <span class="text-danger">*</span> are mandatory.</p>
<form method="POST" action="{{ route('sales.request.store') }}" enctype="multipart/form-data">
    @csrf
    <input type="hidden" name="form_token" value="{{ $formToken }}">
    @include('tickets._fields', ['internal' => true])
    <button class="btn btn-brand btn-lg w-100 mb-4"><i class="bi bi-send"></i> Submit Service Request</button>
</form>
@endsection
@push('scripts')
<script>
    // Category-specific fields
    const cat = document.getElementById('category_id');
    const toggleCat = () => {
        const code = cat.selectedOptions[0]?.dataset.code || '';
        document.querySelectorAll('.cat-field').forEach(f => f.classList.toggle('d-none', !f.dataset.cats.split(',').includes(code)));
    };
    cat.addEventListener('change', toggleCat); toggleCat();
</script>
@endpush