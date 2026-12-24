<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class ActivityLogger
{
    public static function record(
        string $type,
        string $description,
        ?Model $record = null,
        ?User $user = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => $user?->id ?? Auth::id(),
            'activity_type' => $type,
            'description' => $description,
            'record_type' => $record ? class_basename($record) : null,
            'record_id' => $record?->getKey(),
            'old_values' => self::scrub($oldValues),
            'new_values' => self::scrub($newValues),
            'ip_address' => Request::ip(),
            'user_agent' => substr((string) Request::userAgent(), 0, 255),
            'created_at' => now(),
        ]);
    }

    /**
     * Remove authentication secrets and cap very long values so audit rows
     * remain safe and useful without duplicating large documents verbatim.
     */
    private static function scrub(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        $clean = [];

        foreach ($values as $key => $value) {
            $key = (string) $key;

            if (in_array(strtolower($key), ['password', 'password_confirmation', 'remember_token', 'token', '_token'], true)) {
                $clean[$key] = '[redacted]';

                continue;
            }

            if (is_array($value)) {
                $clean[$key] = self::scrub($value);

                continue;
            }

            if (is_string($value) && mb_strlen($value) > 500) {
                $clean[$key] = mb_substr($value, 0, 500).'…';

                continue;
            }

            $clean[$key] = $value;
        }

        return $clean;
    }
}
