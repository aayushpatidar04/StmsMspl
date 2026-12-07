@extends('layouts.app')
@section('title', 'MIS and Reports')
@section('content')
<h4 class="mb-3">MIS and Reports</h4>
<div class="row g-3">
    @foreach($reports as $key => $label)
        <div class="col-md-6 col-xl-4"><a href="{{ route('reports.show', $key) }}" class="card stat-card border-primary-s h-100"><div class="card-body"><i class="bi bi-file-earmark-bar-graph text-primary"></i> {{ $label }}</div></a></div>
    @endforeach
</div>
<p class="small text-muted mt-3">SLA compliance and customer satisfaction reports are part of Phase 2. All reports export to Excel / CSV and can be printed or saved as PDF from the browser.</p>
@endsection
