@extends('layouts.app')
@section('title', 'Sales Email Schedules')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h4 class="mb-0">Sales Team Dashboard Email Schedules</h4><a href="{{ route('admin.schedules.create') }}" class="btn btn-sm btn-brand"><i class="bi bi-plus"></i> Add Schedule</a></div>
<p class="small text-muted">Each salesperson receives only the tickets linked to them. Reporting managers receive the combined list for their team. Phase 1 supports daily summaries; weekly and monthly schedules are also available.</p>
<div class="card"><table class="table table-sm mb-0">
    <thead><tr><th>Name</th><th>Frequency</th><th>Time</th><th>Branch</th><th>Recipients</th><th>Excel</th><th>Last sent</th><th>Active</th><th></th></tr></thead>
    <tbody>@forelse($schedules as $s)
        <tr><td>{{ $s->name }}</td><td>{{ ucfirst($s->frequency) }}{{ $s->frequency === 'weekly' ? ' ('.\App\Models\WorkingSchedule::DAYS[$s->weekday ?? 1].')' : '' }}{{ $s->frequency === 'monthly' ? ' (day '.$s->month_day.')' : '' }}</td>
            <td>{{ substr($s->send_time, 0, 5) }}</td><td>{{ $s->branch?->name ?? 'All' }}</td>
            <td class="small">{{ $s->send_to_salespersons ? 'Salespersons' : '' }}{{ $s->send_to_managers ? ' + managers' : '' }}{{ $s->extra_recipients ? ' + '.$s->extra_recipients : '' }}</td>
            <td>{{ $s->attach_excel ? 'Yes' : 'No' }}</td><td class="small">{{ fmt_dt($s->last_sent_at) }}</td><td>{{ $s->is_active ? 'Yes' : 'No' }}</td>
            <td class="text-nowrap"><a href="{{ route('admin.schedules.edit', $s) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                <form method="POST" action="{{ route('admin.schedules.send', $s) }}" class="d-inline" data-confirm="Send this summary now?">@csrf<button class="btn btn-sm btn-outline-success">Send now</button></form>
                <form method="POST" action="{{ route('admin.schedules.destroy', $s) }}" class="d-inline" data-confirm="Delete schedule?">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger">Delete</button></form></td></tr>
    @empty <tr><td colspan="9" class="text-center text-muted">No schedules.</td></tr> @endforelse</tbody>
</table></div>
@endsection
