<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'activity_type',
        'description',
        'record_type',
        'record_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Audit records are append-only. This does not prevent a database
        // administrator from changing them, but it prevents application code
        // from silently rewriting history.
        static::updating(function (): void {
            throw new \LogicException('Activity logs are append-only.');
        });

        static::deleting(function (): void {
            throw new \LogicException('Activity logs are append-only.');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getActorNameAttribute(): string
    {
        return $this->user?->name ?? 'System / Public kiosk';
    }

    public function getActorRoleAttribute(): string
    {
        return $this->user?->role_label ?? 'Client';
    }

    public function scopeFilter($query, array $filters)
    {
        return $query
            ->when($filters['search'] ?? null, function ($q, $term) {
                $term = '%'.trim($term).'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('description', 'like', $term)
                        ->orWhere('activity_type', 'like', $term)
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', $term));
                });
            })
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('activity_type', $type))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('created_at', '<=', $to));
    }
}
