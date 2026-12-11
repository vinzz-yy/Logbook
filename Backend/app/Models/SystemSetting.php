<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $fillable = ['setting_key', 'setting_value'];

    private static ?array $cache = null;

    public static function allValues(): array
    {
        if (self::$cache === null) {
            self::$cache = self::query()->pluck('setting_value', 'setting_key')->all();
        }

        return self::$cache;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        return self::allValues()[$key] ?? $default;
    }

    public static function put(string $key, ?string $value): void
    {
        self::updateOrCreate(['setting_key' => $key], ['setting_value' => $value]);
        self::$cache = null;
    }

    public static function flushCache(): void
    {
        self::$cache = null;
    }

    public function getLogoUrlAttribute(): string
    {
        return self::logoUrl();
    }

    public static function logoUrl(): string
    {
        $path = trim((string) self::get('logo_path', 'ui/logo/dmw-logo.png'));

        // Uploaded logos live in the public disk.
        if (str_starts_with($path, 'uploads/')) {
            return asset($path);
        }

        // Authored UI assets are streamed by FrontendAssetController.
        if (str_starts_with($path, 'ui/')) {
            $url = url('/assets/ui/'.substr($path, 3));
            $file = base_path('../Frontend/'.$path);

            if (is_file($file)) {
                $url .= '?v='.filemtime($file);
            }

            return $url;
        }

        // Public assets such as assets/images/dmw-logo.png.
        if (str_starts_with($path, 'assets/')) {
            return asset($path);
        }

        return asset($path);
    }
}