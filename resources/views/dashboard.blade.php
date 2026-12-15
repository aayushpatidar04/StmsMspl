@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h4 class="mb-0">Service Dashboard</h4>
    <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#filters"><i class="bi bi-funnel"></i> Filters</button>
</div>

<form id="filters" class="card card-body mb-3 collapse {{ request()->hasAny(['from','to','branch_id','engineer_id','category_id','priority_id','salesperson_id','coordinator_id','manager_id','customer','status']) ? 'show' : '' }}">
    <div class="row g-2">
        <div class="col-6 col-md-2"><label class="form-label small">From</label><input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm"></div>
        <div class="col-6 col-md-2"><label class="form-label small">To</label><input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm"></div>
        @include('partials.select', ['name' => 'branch_id', 'label' => 'Branch', 'options' => $branches, 'col' => 'col-6 col-md-2'])
        @include('partials.select', ['name' => 'coordinator_id', 'label' => 'Coordinator', 'options' => $coordinators, 'col' => 'col-6 col-md-2'])
        @include('partials.select', ['name' => 'manager_id', 'label' => 'Service Manager', 'options' => $managers, 'col' => 'col-6 col-md-2'])
        @include('partials.select', ['name' => 'engineer_id', 'label' => 'Engineer', 'options' => $engineers, 'col' => 'col-6 col-md-2'])
        <div class="col-6 col-md-2"><label class="form-label small">Customer</label><input name="customer" value="{{ request('customer') }}" class="form-control form-control-sm"></div>
        @include('partials.select', ['name' => 'salesperson_id', 'label' => 'Salesperson', 'options' => $salespersons, 'col' => 'col-6 col-md-2'])
        @include('partials.select', ['name' => 'category_id', 'label' => 'Category', 'options' => $categories, 'col' => 'col-6 col-md-2'])
        @include('partials.select', ['name' => 'priority_id', 'label' => 'Priority', 'options' => $priorities, 'col' => 'col-6 col-md-2'])
        <div class="col-6 col-md-2"><label class="form-label small">Status</label>
            <select name="status" class="form-select form-select-sm"><option value="">All</option>
                @foreach(\App\Support\TicketStatus::options() as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
            </select></div>
        <div class="col-6 col-md-2 d-flex align-items-end gap-1"><button class="btn btn-sm btn-brand w-100">Apply</button><a href="{{ route('dashboard') }}" class="btn btn-sm btn-light">Reset</a></div>
    </div>
</form>

@php($qs = request()->except('card', 'page'))
<div class="row g-2 mb-3">
    @foreach(\App\Support\TicketQuery::CARDS as $key => [$label, $icon, $color])
        <div class="col-6 col-md-4 col-xl-2">
            <a href="{{ route('tickets.index', $qs + ['card' => $key]) }}" class="card stat-card border-{{ $color }}-s h-100">
                <div class="card-body py-2 px-3">
                    <div class="d-flex justify-content-between"><span class="small text-muted">{{ $label }}</span><i class="bi {{ $icon }} text-muted"></i></div>
                    <div class="num">{{ $counts[$key] }}</div>
                </div>
            </a>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Tickets by Status</div><div class="card-body" style="height:260px;position:relative;"><canvas id="cStatus"></canvas></div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Open Tickets by Branch</div><div class="card-body" style="height:260px;position:relative;"><canvas id="cBranch"></canvas></div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Requests Received – Last 14 Days</div><div class="card-body" style="height:260px;position:relative;"><canvas id="cDaily"></canvas></div></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between">New &amp; Unacknowledged <a href="{{ route('escalations.index') }}" class="small">Escalations →</a></div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Ticket</th><th>Customer</th><th>Received</th><th>Working time</th><th>Level</th><th>Next escalation</th></tr></thead>
                    <tbody>
                    @forelse($unacknowledged as [$t, $s])
                        <tr>
                            <td><a href="{{ route('tickets.show', $t) }}">{{ $t->ticket_no }}</a></td>
                            <td>{{ $t->customer_name }}<div class="small text-muted">{{ $t->branch->name }}</div></td>
                            <td class="small">{{ fmt_dt($t->received_at) }}</td>
                            <td>{{ fmt_minutes($s['working_minutes']) }}</td>
                            <td><span class="badge {{ $t->escalation_level > 1 ? 'bg-danger' : 'bg-secondary' }}">L{{ $t->escalation_level }}</span></td>
                            <td class="small">{{ $s['next_at'] ? 'L'.$s['next_level'].' at '.fmt_dt($s['next_at']) : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">No unacknowledged requests.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between">FSR Verification Pending <a href="{{ route('fsr.index') }}" class="small">All FSRs →</a></div>
            <ul class="list-group list-group-flush">
                @forelse($fsrPending as $t)
                    <li class="list-group-item d-flex justify-content-between">
                        <span><a href="{{ route('tickets.show', $t) }}">{{ $t->ticket_no }}</a> · {{ $t->customer_name }}</span>
                        <span class="small text-muted">{{ $t->latestVisit?->engineer?->name }}</span>
                    </li>
                @empty
                    <li class="list-group-item text-muted text-center">Nothing to verify.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
    const c = @json($chart);
    const palette = ['#1f4e79','#e8711c','#20c997','#6f42c1','#dc3545','#0dcaf0','#ffc107','#198754','#6c757d','#fd7e14','#6610f2','#0d6efd','#adb5bd','#212529','#d63384'];
    new Chart(document.getElementById('cStatus'), { type: 'doughnut', data: { labels: c.status.labels, datasets: [{ data: c.status.data, backgroundColor: palette }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } } } });
    new Chart(document.getElementById('cBranch'), { type: 'bar', data: { labels: c.branch.labels, datasets: [{ label: 'Open tickets', data: c.branch.data, backgroundColor: '#1f4e79' }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
    new Chart(document.getElementById('cDaily'), { type: 'line', data: { labels: c.daily.labels, datasets: [{ label: 'Requests', data: c.daily.data, borderColor: '#e8711c', backgroundColor: 'rgba(232,113,28,.15)', fill: true, tension: .3 }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
    // Auto-refresh the dashboard every 2 minutes for near real-time visibility
    setTimeout(() => location.reload(), 120000);
</script>
@endpush
