<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferenceSequence extends Model
{
    protected $fillable = ['sequence_date', 'last_number'];

    protected function casts(): array
    {
        return ['sequence_date' => 'date'];
    }
}
