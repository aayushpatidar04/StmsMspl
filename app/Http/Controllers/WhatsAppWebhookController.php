<?php

namespace App\Http\Controllers;

use App\Models\NotificationLog;
use App\Support\Settings;
use Illuminate\Http\Request;

/**
 * Receives WhatsApp Cloud API delivery status callbacks (sent / delivered / read / failed).
 * Configure the callback URL https://your-domain/webhooks/whatsapp in the Meta developer console.
 */
class WhatsAppWebhookController extends Controller
{
    public function verify(Request $request)
    {
        $expected = Settings::get('whatsapp_verify_token');
        if ($expected && $request->query('hub_mode') === 'subscribe' && hash_equals($expected, (string) $request->query('hub_verify_token'))) {
            return response((string) $request->query('hub_challenge'), 200);
        }

        return response('Forbidden', 403);
    }

    public function handle(Request $request)
    {
        $secret = Settings::get('whatsapp_app_secret');
        if ($secret) {
            $sig = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);
            abort_unless(hash_equals($sig, (string) $request->header('X-Hub-Signature-256')), 403);
        }
        foreach ((array) $request->input('entry', []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                foreach ((array) ($change['value']['statuses'] ?? []) as $st) {
                    $log = NotificationLog::where('provider_message_id', $st['id'] ?? '')->first();
                    if ($log) {
                        $log->delivery_status = $st['status'] ?? null;
                        if (($st['status'] ?? '') === 'failed') {
                            $log->status = 'failed';
                            $log->error = mb_substr(json_encode($st['errors'] ?? []), 0, 2000);
                        }
                        $log->save();
                    }
                }
            }
        }

        return response()->json(['ok' => true]);
    }
}
