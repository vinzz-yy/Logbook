<?php

namespace App\Support;

use Illuminate\Http\Request;

class LogbookAccess
{
    private const SESSION_KEY = 'logbook_access';

    /**
     * Grant access to one personal logbook record, replacing any earlier
     * grants in this session so shared kiosk browsers cannot revisit records
     * left open by a previous visitor.
     */
    public static function grant(Request $request, string $reference): void
    {
        $request->session()->forget(self::SESSION_KEY);
        $request->session()->put(self::SESSION_KEY.'.'.$reference, true);
    }

    public static function clear(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }

    public static function allows(Request $request, string $reference): bool
    {
        return $request->session()->get(self::SESSION_KEY.'.'.$reference) === true;
    }
}
