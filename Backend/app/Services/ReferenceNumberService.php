<?php

namespace App\Services;

use App\Models\ReferenceSequence;
use App\Models\SystemSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReferenceNumberService
{
    /**
     * Generate the next daily reference number in a locked transaction so two
     * kiosks can never receive the same number.
     */
    public function next(?Carbon $date = null): string
    {
        $date ??= now();
        $day = $date->toDateString();

        return DB::transaction(function () use ($date, $day) {
            // Create the daily row atomically before locking so concurrent
            // kiosks cannot both observe a missing sequence.
            DB::table('reference_sequences')->insertOrIgnore([
                'sequence_date' => $day,
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $sequence = ReferenceSequence::query()
                ->where('sequence_date', $day)
                ->lockForUpdate()
                ->firstOrFail();

            $sequence->last_number = (int) $sequence->last_number + 1;
            $sequence->save();

            $format = SystemSetting::get('reference_format', 'DMW-SFLU-{Y}{m}{d}-{seq}');

            return str_replace(
                ['{Y}', '{m}', '{d}', '{seq}'],
                [$date->format('Y'), $date->format('m'), $date->format('d'), str_pad((string) $sequence->last_number, 4, '0', STR_PAD_LEFT)],
                $format
            );
        });
    }
}
