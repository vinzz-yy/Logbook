<?php

namespace App\Support;

class ExportSanitizer
{
    /**
     * Neutralise spreadsheet formula injection while leaving ordinary text
     * readable. Values beginning with =, +, -, @, tab or carriage return are
     * treated as text by Excel-compatible applications.
     */
    public static function text(mixed $value): string
    {
        $text = (string) $value;

        if ($text !== '' && preg_match('/^[=+\-@\t\r\n]/', $text) === 1) {
            return "'".$text;
        }

        return $text;
    }
}
