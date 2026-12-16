<?php

namespace App\Support;

/**
 * Prevent spreadsheet applications from interpreting untrusted CSV cells as formulas.
 */
final class CsvFormulaProtection
{
    /**
     * Prefix formula-like text with an apostrophe while leaving ordinary values untouched.
     * Numeric values are intentionally preserved as numeric values.
     */
    public static function sanitize(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        // Spreadsheet applications may treat cells as formulas even when whitespace,
        // control characters, or a UTF-8 BOM precede the formula marker.
        $unicodeWhitespaceMatch = preg_match(
            '/^(?:[\p{Z}\s]|\x{FEFF})*[=+\-@]/u',
            $value
        );

        // Keep a byte-oriented fallback for strings containing malformed UTF-8.
        $asciiWhitespaceMatch = preg_match(
            '/^[\x00-\x20\xEF\xBB\xBF]*[=+\-@]/',
            $value
        );

        $startsWithFormulaAfterWhitespace = $unicodeWhitespaceMatch === 1
            || $asciiWhitespaceMatch === 1;

        // A leading tab, carriage return, or line feed is also unsafe in CSV exports.
        $startsWithControlCharacter = preg_match('/^[\x00-\x1F]/', $value) === 1;

        if ($startsWithFormulaAfterWhitespace || $startsWithControlCharacter) {
            return "'" . $value;
        }

        return $value;
    }
}