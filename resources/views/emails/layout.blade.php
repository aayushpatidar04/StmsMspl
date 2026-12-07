<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>{{ $subject }}</title></head>
<body style="margin:0;background:#f4f6f9;font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#222">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f9;padding:20px 0"><tr><td align="center">
    <table width="600" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:6px;overflow:hidden;max-width:96%">
        <tr><td style="background:#1f4e79;color:#fff;padding:14px 20px;font-size:16px;font-weight:bold">
            @if(setting('logo_path'))<img src="{{ asset(setting('logo_path')) }}" alt="" style="height:28px;vertical-align:middle;background:#fff;border-radius:3px;padding:2px;margin-right:8px">@endif
            {{ setting('company_name') ?: config('stms.company_name') }} – Service Support</td></tr>
        <tr><td style="padding:20px;line-height:1.55">{!! nl2br(e($body)) !!}</td></tr>
        <tr><td style="padding:10px 20px;background:#f8f9fa;color:#777;font-size:11px">This is an automated message from the {{ setting('company_short') ?: config('stms.short_name') }} Service Ticket Management System.</td></tr>
    </table>
</td></tr></table>
</body></html>
