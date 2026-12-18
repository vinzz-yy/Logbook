<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Carbon\Carbon;

class LogbookEntry extends Model
{
    protected $fillable = [
        'reference_number',
        'client_id',
        'visit_purpose_id',
        'other_purpose',
        'office_section',
        'person_to_visit',
        'visit_location',
        'visit_province',
        'visit_municipality',
        'visit_barangay',
        'additional_concerns',
        'visit_date',
        'arrival_time',
        'status',
        'remarks',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'archived_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function purpose(): BelongsTo
    {
        return $this->belongsTo(VisitPurpose::class, 'visit_purpose_id');
    }

    public function consent(): HasOne
    {
        return $this->hasOne(ClientConsent::class);
    }

    public function getPurposeLabelAttribute(): string
    {
        return $this->other_purpose
            ?: $this->purpose?->purpose_name
            ?: 'Not recorded';
    }

    public function getVisitLocationLabelAttribute(): string
    {
        return $this->visit_location ?: 'Not recorded';
    }

    public function getProvinceLabelAttribute(): string
    {
        return $this->visit_province ?: 'Not recorded';
    }

    public function getMunicipalityLabelAttribute(): string
    {
        return $this->visit_municipality ?: 'Not recorded';
    }

    public function getBarangayLabelAttribute(): string
    {
        return $this->visit_barangay ?: 'Not recorded';
    }

    public function getVisitDateLabelAttribute(): string
    {
        return $this->visit_date?->format('F j, Y') ?? '—';
    }

    public function getArrivalTimeLabelAttribute(): string
    {
        return $this->arrival_time
            ? Carbon::parse($this->arrival_time)->format('g:i A')
            : '—';
    }

    public function getOfficeLabelAttribute(): string
    {
        return $this->office_section ?: ($this->person_to_visit ?: 'Not recorded');
    }

    public function scopeActive($query)
    {
        return $query->whereNull('archived_at');
    }

    /**
     * Apply the shared logbook filters.
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function ($q, $term) {
                $term = '%'.trim($term).'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('reference_number', 'like', $term)
                        ->orWhere('visit_location', 'like', $term)
                        ->orWhere('visit_province', 'like', $term)
                        ->orWhere('visit_municipality', 'like', $term)
                        ->orWhere('visit_barangay', 'like', $term)
                        ->orWhere('office_section', 'like', $term)
                        ->orWhere('person_to_visit', 'like', $term)
                        ->orWhere('other_purpose', 'like', $term)
                        ->orWhereHas('purpose', fn ($purposeQuery) => $purposeQuery->where('purpose_name', 'like', $term))
                        ->orWhereHas('client', function ($clientQuery) use ($term) {
                            $clientQuery->where('first_name', 'like', $term)
                                ->orWhere('last_name', 'like', $term)
                                ->orWhere('contact_number', 'like', $term)
                                ->orWhereRaw("CONCAT_WS(' ', first_name, middle_name, last_name) LIKE ?", [$term]);
                        });
                });
            })
            ->when($filters['purpose'] ?? null, fn ($q, $purpose) => $q->where('visit_purpose_id', $purpose))
            ->when($filters['municipality'] ?? null, function ($q, $municipality) {
                $municipality = trim($municipality);

                if (strcasecmp($municipality, 'Not recorded') === 0) {
                    return $q->where(function ($missing) {
                        $missing->whereNull('visit_municipality')->orWhere('visit_municipality', '');
                    });
                }

                return $q->where('visit_municipality', 'like', '%'.$municipality.'%');
            })
            ->when($filters['date'] ?? null, fn ($q, $date) => $q->whereDate('visit_date', $date))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('visit_date', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('visit_date', '<=', $to));
    }
}
