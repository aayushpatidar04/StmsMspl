@extends('layouts.app')
@section('title', 'Settings')
@php($v = fn ($k, $d = '') => old($k, setting($k, $d)))
@section('content')
<h4 class="mb-3">Administration &amp; Settings</h4>
<form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
    @csrf @method('PUT')
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card mb-3"><div class="card-header">Company &amp; branding</div><div class="card-body row g-2">
                <div class="col-md-8"><label class="form-label small">Company name</label><input name="company_name" value="{{ $v('company_name', config('stms.company_name')) }}" class="form-control form-control-sm"></div>
                <div class="col-md-4"><label class="form-label small">Short name</label><input name="company_short" value="{{ $v('company_short', config('stms.short_name')) }}" class="form-control form-control-sm"></div>
                <div class="col-md-8"><label class="form-label small">Logo (PNG/JPG, max 1 MB)</label><input type="file" name="logo" accept="image/png,image/jpeg" class="form-control form-control-sm"></div>
                <div class="col-md-4">@if(setting('logo_path'))<img src="{{ asset(setting('logo_path')) }}" style="max-height:50px" class="mt-3">@endif</div>
            </div></div>

            <div class="card mb-3"><div class="card-header">Email (SMTP)</div><div class="card-body row g-2">
                <div class="col-md-8"><label class="form-label small">SMTP host</label><input name="smtp_host" value="{{ $v('smtp_host') }}" class="form-control form-control-sm" placeholder="mail.yourdomain.com"></div>
                <div class="col-md-4"><label class="form-label small">Port</label><input name="smtp_port" value="{{ $v('smtp_port', 587) }}" class="form-control form-control-sm"></div>
                <div class="col-md-6"><label class="form-label small">Username</label><input name="smtp_username" value="{{ $v('smtp_username') }}" class="form-control form-control-sm" autocomplete="off"></div>
                <div class="col-md-6"><label class="form-label small">Password</label><input type="password" name="smtp_password" class="form-control form-control-sm" placeholder="{{ setting('smtp_password') ? '•••••• (saved)' : '' }}" autocomplete="new-password"></div>
                <div class="col-md-4"><label class="form-label small">Encryption</label><select name="smtp_encryption" class="form-select form-select-sm">@foreach(['tls' => 'TLS (587)', 'ssl' => 'SSL (465)', 'none' => 'None'] as $k => $l)<option value="{{ $k }}" @selected($v('smtp_encryption', 'tls') === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label small">From address</label><input name="mail_from_address" value="{{ $v('mail_from_address') }}" class="form-control form-control-sm"></div>
                <div class="col-md-4"><label class="form-label small">From name</label><input name="mail_from_name" value="{{ $v('mail_from_name') }}" class="form-control form-control-sm"></div>
            </div></div>

            <div class="card mb-3"><div class="card-header">WhatsApp Business Cloud API</div><div class="card-body row g-2">
                <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="whatsapp_enabled" value="1" id="wae" @checked(setting('whatsapp_enabled') == '1')><label class="form-check-label" for="wae">Enable WhatsApp sending</label></div></div>
                <div class="col-md-6"><label class="form-label small">Phone number ID</label><input name="whatsapp_phone_number_id" value="{{ $v('whatsapp_phone_number_id') }}" class="form-control form-control-sm"></div>
                <div class="col-md-6"><label class="form-label small">WhatsApp Business Account ID</label><input name="whatsapp_business_account_id" value="{{ $v('whatsapp_business_account_id') }}" class="form-control form-control-sm"></div>
                <div class="col-12"><label class="form-label small">Permanent access token</label><input type="password" name="whatsapp_token" class="form-control form-control-sm" placeholder="{{ setting('whatsapp_token') ? '•••••• (saved)' : '' }}" autocomplete="new-password"></div>
                <div class="col-md-3"><label class="form-label small">API version</label><input name="whatsapp_api_version" value="{{ $v('whatsapp_api_version', 'v21.0') }}" class="form-control form-control-sm"></div>
                <div class="col-md-3"><label class="form-label small">Country code</label><input name="whatsapp_country_code" value="{{ $v('whatsapp_country_code', '91') }}" class="form-control form-control-sm"></div>
                <div class="col-md-3"><label class="form-label small">Template language</label><input name="whatsapp_template_lang" value="{{ $v('whatsapp_template_lang', 'en') }}" class="form-control form-control-sm"></div>
                <div class="col-md-3"><label class="form-label small">Webhook verify token</label><input type="password" name="whatsapp_verify_token" class="form-control form-control-sm" placeholder="{{ setting('whatsapp_verify_token') ? '(saved)' : '' }}"></div>
                <div class="col-md-6"><label class="form-label small">App secret (webhook signature)</label><input type="password" name="whatsapp_app_secret" class="form-control form-control-sm" placeholder="{{ setting('whatsapp_app_secret') ? '(saved)' : '' }}"></div>
                <div class="col-md-6 small text-muted pt-4">Webhook URL: <code>{{ url('/webhooks/whatsapp') }}</code></div>
            </div></div>

            <div class="card mb-3"><div class="card-header">Google Sheets Sync</div><div class="card-body row g-2">
                <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="google_sheets_enabled" value="1" id="gse" @checked(setting('google_sheets_enabled') == '1')><label class="form-check-label" for="gse">Enable Google Sheets sync</label></div></div>
                <div class="col-12"><label class="form-label small">Spreadsheet ID</label><input name="google_sheets_spreadsheet_id" value="{{ $v('google_sheets_spreadsheet_id') }}" class="form-control form-control-sm" placeholder="From URL: docs.google.com/spreadsheets/d/{ID}/edit"></div>
                <div class="col-12"><label class="form-label small">Service Account JSON</label><textarea name="google_sheets_service_account_json" class="form-control form-control-sm" rows="4" placeholder='{"type":"service_account","project_id":"...","private_key_id":"...","private_key":"-----BEGIN PRIVATE KEY-----\n...","client_email":"...","client_id":"...","auth_uri":"https://accounts.google.com/o/oauth2/auth","token_uri":"https://oauth2.googleapis.com/token","auth_provider_x509_cert_url":"https://www.googleapis.com/oauth2/v1/certs","client_x509_cert_url":"..."}'>{{ json_encode($v('google_sheets_service_account_json')) }}</textarea><div class="form-text">Paste the full JSON from Google Cloud Console → Service Account → Keys → Create new key (JSON)</div></div>
                <div class="col-md-6"><label class="form-label small">Tickets sheet range</label><input name="google_sheets_tickets_range" value="{{ $v('google_sheets_tickets_range', 'Tickets') }}" class="form-control form-control-sm" placeholder="e.g. Tickets"></div>
                <div class="col-md-6"><label class="form-label small">Assignments sheet range</label><input name="google_sheets_assignments_range" value="{{ $v('google_sheets_assignments_range', 'Assignments') }}" class="form-control form-control-sm" placeholder="e.g. Assignments"></div>
                <div class="col-md-6"><label class="form-label small">Visits sheet range</label><input name="google_sheets_visits_range" value="{{ $v('google_sheets_visits_range', 'Visits') }}" class="form-control form-control-sm" placeholder="e.g. Visits"></div>
                <div class="col-md-6"><label class="form-label small">Pending Actions sheet range</label><input name="google_sheets_pending_actions_range" value="{{ $v('google_sheets_pending_actions_range', 'PendingActions') }}" class="form-control form-control-sm" placeholder="e.g. PendingActions"></div>
            </div></div>
        </div>

        <div class="col-lg-6">
            <div class="card mb-3"><div class="card-header">Escalation timelines (company default, working hours)</div><div class="card-body row g-2">
                @foreach([2 => 'Level 2 – Service Manager', 3 => 'Level 3 – Service Head', 4 => 'Level 4 – Service Director'] as $lvl => $l)
                    <div class="col-md-4"><label class="form-label small">{{ $l }}</label><input type="number" step="0.25" name="escalation_hours[{{ $lvl }}]" value="{{ old('escalation_hours.'.$lvl, $escalation[$lvl] ?? '') }}" class="form-control form-control-sm" required></div>
                @endforeach
                <div class="form-text">Branch-specific overrides can be set in the Branch Master.</div>
            </div></div>

            <div class="card mb-3"><div class="card-header">Engineer links, uploads &amp; reminders</div><div class="card-body row g-2">
                <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="engineer_otp_enabled" value="1" id="otp" @checked(setting('engineer_otp_enabled', true) !== '0' && setting('engineer_otp_enabled', true) !== false)><label class="form-check-label" for="otp">Require OTP verification for engineer links (recommended)</label></div></div>
                @foreach([
                    'engineer_link_days' => ['Engineer link validity (days)', 7], 'otp_valid_minutes' => ['OTP validity (minutes)', 10], 'device_trust_days' => ['Trust verified device (days)', 7],
                    'max_upload_mb' => ['Max upload size (MB)', 10], 'acceptance_reminder_minutes' => ['Acceptance reminder after (min)', 30], 'attendance_delay_minutes' => ['Attendance delay alert after (min)', 30],
                    'fsr_pending_hours' => ['FSR pending reminder after (hrs)', 4], 'pending_reminder_hours' => ['Overdue pending reminder every (hrs)', 24], 'backup_keep_days' => ['Keep backups (days)', 14],
                    'data_retention_years' => ['Data retention (years)', 8], 'feedback_low_threshold' => ['Low feedback threshold (Phase 2)', 2],
                ] as $k => [$l, $d])
                    <div class="col-md-4"><label class="form-label small">{{ $l }}</label><input type="number" name="{{ $k }}" value="{{ $v($k, $d) }}" class="form-control form-control-sm"></div>
                @endforeach
            </div></div>

            <div class="card mb-3"><div class="card-header">Notification types (enable / disable)</div><div class="card-body p-0">
                <table class="table table-sm mb-0 small"><thead><tr><th>Event</th><th>Email</th><th>WhatsApp</th><th>Dashboard</th></tr></thead><tbody>
                @foreach($events as $event => [$label, $channels])
                    <tr><td>{{ $label }}</td>
                        @foreach(['email', 'whatsapp', 'dashboard'] as $ch)
                            <td>@if(in_array($ch, $channels))<input type="checkbox" class="form-check-input" name="notify[{{ $event }}][{{ $ch }}]" value="1" @checked(setting("notify.$event.$ch", '1') != '0')>@endif</td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody></table>
            </div></div>
        </div>
    </div>
    <button class="btn btn-brand mb-4"><i class="bi bi-save"></i> Save settings</button>
</form>

<div class="row g-3">
    <div class="col-md-6"><form method="POST" action="{{ route('admin.settings.test', 'smtp') }}" class="card card-body">@csrf
        <h6>Test SMTP connection</h6><div class="input-group input-group-sm"><input type="email" name="test_email" class="form-control" placeholder="Send test email to…" required><button class="btn btn-outline-primary">Test</button></div>
    </form></div>
    <div class="col-md-6"><form method="POST" action="{{ route('admin.settings.test', 'whatsapp') }}" class="card card-body">@csrf
        <h6>Test WhatsApp connection</h6>
        <div class="input-group input-group-sm"><input name="test_number" class="form-control" placeholder="Optional test number"><input name="test_template" class="form-control" placeholder="Template e.g. hello_world"><button class="btn btn-outline-success">Test</button></div>
    </form></div>
    <div class="col-md-6"><form method="POST" action="{{ route('admin.settings.test', 'google_sheets') }}" class="card card-body">@csrf
        <h6>Test Google Sheets connection</h6>
        <button class="btn btn-outline-info">Test Connection</button>
    </form></div>
</div>
<div class="card mt-3"><div class="card-header">Recent integration tests</div><ul class="list-group list-group-flush small">
    @forelse($logs as $l)<li class="list-group-item">{{ fmt_dt($l->created_at) }} · {{ $l->service }} · <span class="{{ $l->success ? 'text-success' : 'text-danger' }}">{{ $l->message }}</span></li>@empty<li class="list-group-item text-muted">None</li>@endforelse
</ul></div>
@endsection
