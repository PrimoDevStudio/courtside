<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Estate-wide settings the office edits in the app: name, contact details,
 * house rules and reminders. Read on most requests, so cached until saved.
 */
class Settings
{
    public const DEFAULTS = [
        'estate_name' => null,
        'contact_email' => null,
        'contact_phone' => null,
        'office_hours' => null,
        'house_rules' => null,
        'reminder_hours' => '24',
    ];

    public static function all(): array
    {
        $stored = Cache::rememberForever('courtside.settings', function () {
            try {
                return Setting::pluck('value', 'key')->all();
            } catch (\Throwable) {
                // Before the first migration there is no table yet.
                return [];
            }
        });

        return array_merge(self::DEFAULTS, ['estate_name' => config('courtside.site_name')], array_filter($stored, fn ($v) => $v !== null && $v !== ''));
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::all()[$key] ?? $default;
    }

    public static function estateName(): string
    {
        return (string) (self::get('estate_name') ?: config('app.name'));
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => is_string($value) ? trim($value) : $value]);
        }

        Cache::forget('courtside.settings');
    }
}
