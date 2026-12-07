<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Service Ticket Summary</title></head>
<body style="margin:0;background:#f4f6f9;font-family:Arial,Helvetica,sans-serif;font-size:13px;color:#222">
<div style="max-width:900px;margin:0 auto;background:#fff;padding:20px">
    <div style="background:#1f4e79;color:#fff;padding:12px 16px;font-size:16px;font-weight:bold">{{ setting('company_short') ?: config('stms.short_name') }} – Service Ticket Summary</div>
    <p>Dear {{ $name }},</p>
    <p>Please find the service ticket summary for your customers for the period <strong>{{ $period }}</strong>.</p>
    <table cellpadding="6" cellspacing="0" style="border-collapse:collapse;margin-bottom:16px">
        @foreach(array_chunk($summary, 4, true) as $chunk)
            <tr>@foreach($chunk as $label => $n)<td style="border:1px solid #dde3ea;background:#f8fafc;min-width:150px"><div style="color:#666;font-size:11px">{{ $label }}</div><div style="font-size:18px;font-weight:bold;color:#1f4e79">{{ $n }}</div></td>@endforeach</tr>
        @endforeach
    </table>
    <table cellpadding="5" cellspacing="0" width="100%" style="border-collapse:collapse;font-size:12px">
        <tr>@foreach($headers as $h)<th style="background:#1f4e79;color:#fff;text-align:left;border:1px solid #1f4e79">{{ $h }}</th>@endforeach</tr>
        @forelse($rows as $r)
            <tr>@foreach($r as $c)<td style="border:1px solid #dde3ea">{{ $c }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="{{ count($headers) }}" style="border:1px solid #dde3ea;color:#888">No tickets in this period.</td></tr>
        @endforelse
    </table>
    <p style="margin-top:16px">Regards,<br>{{ setting('company_short') ?: config('stms.short_name') }} Service Support Team</p>
    <p style="color:#888;font-size:11px">This is an automated service ticket summary. You are receiving only the tickets linked to you.</p>
</div>
</body></html>
