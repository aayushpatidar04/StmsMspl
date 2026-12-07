<?php

namespace App\Services;

use App\Models\IntegrationLog;
use App\Support\Settings;
use Illuminate\Support\Facades\Http;

/**
 * Official WhatsApp Business Cloud API client (graph.facebook.com).
 */
class WhatsAppService
{
    public function isConfigured(): bool
    {
        return Settings::bool('whatsapp_enabled') && Settings::get('whatsapp_phone_number_id') && Settings::get('whatsapp_token');
    }

    public static function normalise(string $number): string
    {
        $digits = preg_replace('/\D+/', '', $number);
        $digits = ltrim($digits, '0');
        if (strlen($digits) === 10) {
            $digits = (Settings::get('whatsapp_country_code') ?: '91').$digits;
        }

        return $digits;
    }

    /**
     * Send a message. If $templateName is given, sends an approved template with positional body parameters,
     * otherwise sends a free-form text message (only delivered inside the 24-hour customer service window).
     *
     * @return array{ok: bool, id: ?string, error: ?string}
     */
    public function send(string $to, string $text, ?string $templateName = null, array $params = [], ?string $lang = null): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'id' => null, 'error' => 'WhatsApp API is not configured or disabled.'];
        }
        $version = Settings::get('whatsapp_api_version') ?: 'v21.0';
        $url = "https://graph.facebook.com/{$version}/".Settings::get('whatsapp_phone_number_id').'/messages';

        $payload = ['messaging_product' => 'whatsapp', 'to' => self::normalise($to)];
        if ($templateName) {
            $payload['type'] = 'template';
            $payload['template'] = [
                'name' => $templateName,
                'language' => ['code' => $lang ?: (Settings::get('whatsapp_template_lang') ?: 'en')],
            ];
            if ($params) {
                $payload['template']['components'] = [[
                    'type' => 'body',
                    'parameters' => array_map(fn ($p) => [
                        'type' => 'text',
                        // Template parameters cannot contain new lines / tabs / 4+ spaces
                        'text' => mb_substr(trim(preg_replace('/\s+/', ' ', (string) $p)) ?: '-', 0, 1000),
                    ], array_values($params)),
                ]];
            }
        } else {
            $payload['type'] = 'text';
            $payload['text'] = ['preview_url' => true, 'body' => mb_substr($text, 0, 4096)];
        }

        try {
            $res = Http::withToken(Settings::get('whatsapp_token'))->timeout(15)->acceptJson()->post($url, $payload);
            if ($res->successful()) {
                return ['ok' => true, 'id' => $res->json('messages.0.id'), 'error' => null];
            }
            $err = $res->json('error.message') ?: $res->body();

            return ['ok' => false, 'id' => null, 'error' => 'HTTP '.$res->status().': '.mb_substr((string) $err, 0, 500)];
        } catch (\Throwable $e) {
            return ['ok' => false, 'id' => null, 'error' => $e->getMessage()];
        }
    }

    public function testConnection(): array
    {
        if (! Settings::get('whatsapp_phone_number_id') || ! Settings::get('whatsapp_token')) {
            return ['ok' => false, 'message' => 'Phone number ID and access token are required.'];
        }
        $version = Settings::get('whatsapp_api_version') ?: 'v21.0';
        try {
            $res = Http::withToken(Settings::get('whatsapp_token'))->timeout(15)
                ->get("https://graph.facebook.com/{$version}/".Settings::get('whatsapp_phone_number_id'), ['fields' => 'display_phone_number,verified_name']);
            $ok = $res->successful();
            $msg = $ok ? 'Connected: '.$res->json('verified_name').' ('.$res->json('display_phone_number').')'
                : 'Failed: '.($res->json('error.message') ?: $res->status());
        } catch (\Throwable $e) {
            $ok = false;
            $msg = 'Failed: '.$e->getMessage();
        }
        IntegrationLog::create(['service' => 'whatsapp', 'action' => 'test_connection', 'success' => $ok, 'message' => $msg]);

        return ['ok' => $ok, 'message' => $msg];
    }
}
