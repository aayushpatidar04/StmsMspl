<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\IntegrationLog;
use App\Services\GoogleSheetsService;
use App\Services\WhatsAppService;
use App\Support\NotificationEvents;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class SettingController extends Controller
{
    public const FIELDS = [
        'company_name' => 'nullable|string|max:200',
        'company_short' => 'nullable|string|max:30',
        'smtp_host' => 'nullable|string|max:200',
        'smtp_port' => 'nullable|integer|min:1|max:65535',
        'smtp_username' => 'nullable|string|max:200',
        'smtp_password' => 'nullable|string|max:200',
        'smtp_encryption' => 'nullable|in:tls,ssl,none',
        'mail_from_address' => 'nullable|email',
        'mail_from_name' => 'nullable|string|max:150',
        'whatsapp_phone_number_id' => 'nullable|string|max:60',
        'whatsapp_business_account_id' => 'nullable|string|max:60',
        'whatsapp_token' => 'nullable|string|max:1000',
        'whatsapp_api_version' => 'nullable|string|max:10',
        'whatsapp_country_code' => 'nullable|digits_between:1,4',
        'whatsapp_template_lang' => 'nullable|string|max:10',
        'whatsapp_verify_token' => 'nullable|string|max:100',
        'whatsapp_app_secret' => 'nullable|string|max:100',
        'google_sheets_spreadsheet_id' => 'nullable|string|max:100',
        'google_sheets_service_account_json' => 'nullable|json',
        'google_sheets_tickets_range' => 'nullable|string|max:50',
        'google_sheets_assignments_range' => 'nullable|string|max:50',
        'google_sheets_visits_range' => 'nullable|string|max:50',
        'google_sheets_pending_actions_range' => 'nullable|string|max:50',
        'engineer_link_days' => 'nullable|integer|min:1|max:60',
        'otp_valid_minutes' => 'nullable|integer|min:2|max:60',
        'device_trust_days' => 'nullable|integer|min:1|max:30',
        'max_upload_mb' => 'nullable|integer|min:1|max:50',
        'acceptance_reminder_minutes' => 'nullable|integer|min:5|max:1440',
        'attendance_delay_minutes' => 'nullable|integer|min:5|max:1440',
        'fsr_pending_hours' => 'nullable|integer|min:1|max:168',
        'pending_reminder_hours' => 'nullable|integer|min:1|max:168',
        'backup_keep_days' => 'nullable|integer|min:1|max:365',
        'data_retention_years' => 'nullable|integer|min:1|max:50',
        'feedback_low_threshold' => 'nullable|integer|min:1|max:5',
    ];

    public const BOOLEANS = ['whatsapp_enabled', 'engineer_otp_enabled', 'google_sheets_enabled'];

    public function edit()
    {
        return view('admin.settings', [
            'events' => NotificationEvents::EVENTS,
            'logs' => IntegrationLog::latest('id')->limit(10)->get(),
            'escalation' => Settings::get('escalation_hours') ?: config('stms.defaults.escalation_hours'),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(self::FIELDS + [
            'logo' => 'nullable|image|mimes:png,jpg,jpeg|max:1024',
            'escalation_hours' => 'required|array',
            'escalation_hours.*' => 'required|numeric|min:0.25|max:500',
            'notify' => 'nullable|array',
        ]);
        foreach (array_keys(self::FIELDS) as $k) {
            Settings::set($k, $data[$k] ?? null);
        }
        foreach (self::BOOLEANS as $k) {
            Settings::set($k, $request->boolean($k) ? '1' : '0');
        }
        $esc = array_map('floatval', $data['escalation_hours']);
        ksort($esc);
        Settings::set('escalation_hours', $esc);
        foreach (NotificationEvents::EVENTS as $event => [, $channels]) {
            foreach ($channels as $ch) {
                Settings::set("notify.{$event}.{$ch}", ! empty($data['notify'][$event][$ch]) ? '1' : '0');
            }
        }
        if ($request->hasFile('logo')) {
            $ext = $request->file('logo')->extension();
            $request->file('logo')->move(public_path('uploads'), 'logo.'.$ext);
            Settings::set('logo_path', 'uploads/logo.'.$ext.'?v='.time());
        }
        AuditLog::record('settings.updated');

        return back()->with('success', 'Settings saved.');
    }

    public function test(Request $request, string $service, WhatsAppService $wa, GoogleSheetsService $sheets)
    {
        if ($service === 'smtp') {
            $to = $request->validate(['test_email' => 'required|email'])['test_email'];
            try {
                Mail::raw('This is a test email from '.config('stms.short_name').' STMS. SMTP is configured correctly.', fn ($m) => $m->to($to)->subject('STMS SMTP test'));
                $ok = true;
                $msg = 'Test email sent to '.$to;
            } catch (\Throwable $e) {
                $ok = false;
                $msg = 'SMTP error: '.$e->getMessage();
            }
            IntegrationLog::create(['service' => 'smtp', 'action' => 'test_connection', 'success' => $ok, 'message' => mb_substr($msg, 0, 1000)]);
        } elseif ($service === 'whatsapp') {
            $r = $wa->testConnection();
            $ok = $r['ok'];
            $msg = $r['message'];
            if ($ok && $request->filled('test_number')) {
                $send = $wa->send($request->input('test_number'), 'Test message from '.config('stms.short_name').' STMS.', $request->input('test_template') ?: null);
                $msg .= $send['ok'] ? ' | Test message sent.' : ' | Send failed: '.$send['error'];
                $ok = $send['ok'];
            }
            IntegrationLog::create(['service' => 'whatsapp', 'action' => 'test_connection', 'success' => $ok, 'message' => mb_substr($msg, 0, 1000)]);
        } elseif ($service === 'google_sheets') {
            $r = $sheets->testConnection();
            $ok = $r['ok'];
            $msg = $r['message'];
            IntegrationLog::create(['service' => 'google_sheets', 'action' => 'test_connection', 'success' => $ok, 'message' => mb_substr($msg, 0, 1000)]);
        } else {
            abort(404);
        }

        return back()->with($ok ? 'success' : 'error', $msg);
    }
}
