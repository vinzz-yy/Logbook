<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'first_name',
        'middle_name',
        'last_name',
        'suffix',
        'sex',
        'age',
        'contact_number',
        'worker_types',
    ];

    protected function casts(): array
    {
        return [
            'age' => 'integer',
            'worker_types' => 'array',
        ];
    }

    public function logbookEntries(): HasMany
    {
        return $this->hasMany(LogbookEntry::class);
    }

    public function consents(): HasMany
    {
        return $this->hasMany(ClientConsent::class);
    }

    public function getFullNameAttribute(): string
    {
        $name = trim(implode(' ', array_filter([
            $this->first_name,
            $this->middle_name,
            $this->last_name,
        ])));

        return $this->suffix ? $name.', '.$this->suffix : $name;
    }

    public function getSexLabelAttribute(): string
    {
        return match ($this->sex) {
            'male' => 'Male',
            'female' => 'Female',
            default => 'Not specified',
        };
    }

    public function getWorkerTypeLabelAttribute(): string
    {
        $labels = [];
        $workerTypes = is_array($this->worker_types) ? $this->worker_types : [];

        foreach (['land_based' => 'Land-based', 'sea_based' => 'Sea-based'] as $value => $label) {
            if (in_array($value, $workerTypes, true)) {
                $labels[] = $label;
            }
        }

        return $labels ? implode(', ', $labels) : 'Not recorded';
    }
}
