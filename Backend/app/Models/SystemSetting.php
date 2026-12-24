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
        $fallback = 'ui/logo/dmw-logo.png';
        $path = trim((string) self::get('logo_path', $fallback));
        $path = str_replace('\\', '/', $path);

        // A restored database backup can contain an arbitrary setting value.
        // Treat logo_path as a relative local path only; never redirect the
        // image to an external origin or allow traversal outside its folder.
        if (
            $path === ''
            || str_starts_with($path, '/')
            || str_contains($path, '..')
            || preg_match('#^[a-z][a-z0-9+.-]*:#i', $path) === 1
        ) {
            $path = $fallback;
        }

        // Uploaded logos live in the public disk.
        if (
            preg_match('#^uploads/logos/[A-Za-z0-9._-]+\.(?:png|jpe?g|webp)$#i', $path) === 1
            && is_file(public_path($path))
        ) {
            return asset($path);
        }

        // Public assets such as assets/images/dmw-logo.png.
        if (
            preg_match('#^assets/[A-Za-z0-9._/-]+$#', $path) === 1
            && is_file(public_path($path))
        ) {
            return asset($path);
        }

        // Authored UI assets are streamed by FrontendAssetController.
        if (preg_match('#^ui/[A-Za-z0-9._/-]+$#', $path) === 1) {
            $file = base_path('../Frontend/'.$path);

            if (is_file($file)) {
                return url('/assets/ui/'.substr($path, 3)).'?v='.filemtime($file);
            }
        }

        $fallbackFile = base_path('../Frontend/'.$fallback);
        $fallbackUrl = url('/assets/ui/'.substr($fallback, 3));

        return is_file($fallbackFile) ? $fallbackUrl.'?v='.filemtime($fallbackFile) : $fallbackUrl;
    }
}
