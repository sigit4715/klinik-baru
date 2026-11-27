<?php

namespace App\Support;

/**
 * Decimal quantities typed by users ("0,25", "2.5", "600") and their display ("2,5").
 */
final class Qty
{
    /** Parse a typed number; comma or dot as decimal separator. Null when empty or not a number. */
    public static function parse(mixed $value, int $decimals = 2): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_int($value) || is_float($value)) {
            return round((float) $value, $decimals);
        }

        $text = str_replace([' ', ','], ['', '.'], trim((string) $value));
        if ($text === '' || ! is_numeric($text)) {
            return null;
        }

        return round((float) $text, $decimals);
    }

    /** 2.5 -> "2,5", 1000 -> "1.000", 0.25 -> "0,25" */
    public static function format(mixed $value, int $decimals = 2): string
    {
        $text = number_format(round((float) $value, $decimals), $decimals, ',', '.');

        return $decimals > 0 ? rtrim(rtrim($text, '0'), ',') : $text;
    }

    /** Value for an input box: numbers as "2,5" (no thousands separator), anything else (old input) as typed */
    public static function input(mixed $value, int $decimals = 2): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (! is_int($value) && ! is_float($value)) {
            return (string) $value;
        }
        $text = number_format(round((float) $value, $decimals), $decimals, ',', '');

        return rtrim(rtrim($text, '0'), ',');
    }

    /** Units from config/pharmacy.php, plus $extra (e.g. an old value) when it is not in the list */
    public static function units(?string $extra = null): array
    {
        $units = config('pharmacy.units', []);
        if ($extra !== null && $extra !== '' && ! in_array($extra, $units, true)) {
            $units[] = $extra;
        }

        return $units;
    }
}
