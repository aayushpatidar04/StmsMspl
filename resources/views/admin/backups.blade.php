@extends('layouts.app')
@section('title', 'Backups')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h4 class="mb-0">Database &amp; Attachment Backups</h4>
    <form method="POST" action="{{ route('admin.backups.run') }}" data-confirm="Create a backup now?">@csrf<button class="btn btn-sm btn-brand"><i class="bi bi-hdd"></i> Back up now</button></form></div>
<p class="small text-muted">Automatic backups run nightly at 01:30 via the scheduler and are kept for {{ setting('backup_keep_days', 14) }} days in <code>storage/app/backups</code>. Download copies regularly to off-server storage. See the backup &amp; restore procedure in the documentation.</p>
<div class="card"><table class="table table-sm mb-0">
    <thead><tr><th>File</th><th>Size</th><th>Created</th><th></th></tr></thead>
    <tbody>@forelse($files as $f)
        <tr><td>{{ $f['name'] }}</td><td>{{ number_format($f['size'] / 1048576, 2) }} MB</td><td>{{ \Illuminate\Support\Carbon::createFromTimestamp($f['time'])->timezone(config('app.timezone'))->format('d-M-Y h:i A') }}</td>
            <td><a href="{{ route('admin.backups.download', ['file' => $f['name']]) }}" class="btn btn-sm btn-outline-primary">Download</a></td></tr>
    @empty <tr><td colspan="4" class="text-muted text-center">No backups yet.</td></tr> @endforelse</tbody>
</table></div>
@endsection
