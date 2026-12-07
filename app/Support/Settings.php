<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

/**
 * Key/value settings stored in DB. Secret values (passwords, tokens) are encrypted at rest.
 */
class Settings
{
    public const SECRET_KEYS = ['smtp_password', 'whatsapp_token', 'whatsapp_verify_token', 'whatsapp_app_secret'];

    protected static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        try {
            if (! Schema::hasTable('settings')) {
                return self::$cache = [];
            }
            self::$cache = Cache::remember('stms_settings', 300, fn () => Setting::pluck('value', 'key')->toArray());
        } catch (\Throwable $e) {
            self::$cache = [];
        }

        return self::$cache;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        if (! array_key_exists($key, $all) || $all[$key] === null || $all[$key] === '') {
            return $default ?? config('stms.defaults.'.$key);
        }
        $value = $all[$key];
        if (in_array($key, self::SECRET_KEYS, true)) {
            try {
                return Crypt::decryptString($value);
            } catch (\Throwable) {
                return null;
            }
        }
        $decoded = json_decode($value, true);

        return json_last_error() === JSON_ERROR_NONE && (is_array($decoded) || is_bool($decoded)) ? $decoded : $value;
    }

    public static function set(string $key, mixed $value): void
    {
        if (in_array($key, self::SECRET_KEYS, true)) {
            if ($value === null || $value === '') {
                return; // keep existing secret when left blank
            }
            $value = Crypt::encryptString((string) $value);
        } elseif (is_array($value) || is_bool($value)) {
            $value = json_encode($value);
        }
        Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        self::flush();
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $v = self::get($key, $default);

        return filter_var($v, FILTER_VALIDATE_BOOLEAN);
    }

    public static function flush(): void
    {
        self::$cache = null;
        Cache::forget('stms_settings');
    }
}
