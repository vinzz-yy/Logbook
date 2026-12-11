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
    ];

    protected function casts(): array
    {
        return [
            'age' => 'integer',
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
}
