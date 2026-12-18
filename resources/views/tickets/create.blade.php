@extends('layouts.app')
@section('title', 'New Service Ticket')
@section('content')
<h4 class="mb-3">Register Service Ticket</h4>
<div id="dupBox" class="alert alert-warning d-none">
    <strong><i class="bi bi-exclamation-triangle"></i> Possible duplicate open tickets</strong> – review before registering. Nothing is filled in automatically.
    <ul class="mb-0 mt-1 small" id="dupList"></ul>
</div>
<form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data">
    @csrf
    @include('tickets._fields', ['internal' => true])
    <div class="d-flex gap-2 mb-4"><button class="btn btn-brand"><i class="bi bi-check2"></i> Register Ticket</button><a href="{{ route('tickets.index') }}" class="btn btn-light">Cancel</a></div>
</form>
@endsection
@push('scripts')
<script>
    // Duplicate warning (manual entry only - never auto-populates)
    let timer;
    document.addEventListener('input', event => {
        if (!event.target.matches('.dup-check')) return;
        clearTimeout(timer);
        timer = setTimeout(async () => {
            const p = new URLSearchParams({
                customer_name: document.querySelector('[name=customer_name]').value,
                contact_number: document.querySelector('[name=contact_number]').value,
            });
            document.querySelectorAll('[name^="products["][name$="[serial_number]"]').forEach((input, index) => {
                if (input.value.trim()) p.append(`serial_numbers[${index}]`, input.value.trim());
            });
            const res = await fetch('{{ route('tickets.duplicates') }}?' + p, { headers: { Accept: 'application/json' } });
            const list = await res.json();
            const box = document.getElementById('dupBox'), ul = document.getElementById('dupList');
            ul.innerHTML = '';
            list.forEach(t => {
                const li = document.createElement('li');
                const a = document.createElement('a'); a.href = t.url; a.target = '_blank'; a.textContent = t.ticket_no;
                li.append(a, document.createTextNode(` – ${t.customer} · ${t.contact} · S/N ${t.serial || '-'} · ${t.status} · ${t.complaint}`));
                ul.appendChild(li);
            });
            box.classList.toggle('d-none', list.length === 0);
        }, 600);
    });
    // Category-specific fields
    const cat = document.getElementById('category_id');
    const toggleCat = () => {
        const code = cat.selectedOptions[0]?.dataset.code || '';
        document.querySelectorAll('.cat-field').forEach(f => f.classList.toggle('d-none', !f.dataset.cats.split(',').includes(code)));
    };
    cat.addEventListener('change', toggleCat); toggleCat();
</script>
@endpush
