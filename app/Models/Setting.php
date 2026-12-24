<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use \App\Models\Concerns\HasUniqueId; // settings are cached as a whole in crm_settings, not through the query cache

    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'company_name'        => 'Space Property Management',
        'company_tagline'     => 'Trusted Real Estate Partner',
        'company_phone'       => '',
        'company_whatsapp'    => '',
        'company_email'       => '',
        'company_address'     => '',
        'company_logo'        => '',
        'backup_time'         => '02:00',
        'backup_daily_keep'   => '30',
        'backup_monthly_keep' => '12',
        'backup_offsite_path' => '',
        'backup_encrypt'      => '1',
        'role_permissions'    => '',
    ];

    public static function allCached(): array
    {
        return Cache::rememberForever('crm_settings', function () {
            try {
                return static::pluck('value', 'key')->all();
            } catch (\Throwable $e) {
                return [];
            }
        });
    }

    public static function get(string $key, $default = null)
    {
        $all = static::allCached();
        $value = $all[$key] ?? null;

        return ($value === null || $value === '') ? ($default ?? (self::DEFAULTS[$key] ?? null)) : $value;
    }

    public static function put(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => is_array($value) ? json_encode($value) : $value]);
        Cache::forget('crm_settings');
    }

    /** role => [modules], merged over config defaults */
    public static function rolePermissions(): array
    {
        $stored = json_decode((string) static::get('role_permissions', ''), true);

        return is_array($stored) ? $stored + config('crm.permissions') : config('crm.permissions');
    }
}
