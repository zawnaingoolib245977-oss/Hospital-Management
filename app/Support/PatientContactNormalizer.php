<?php

namespace App\Support;

/**
 * Normalises patient contact values before exact comparison.
 *
 * Only deterministic, loss-free formatting changes are made:
 * - phone values are reduced to their digit characters;
 * - email values are trimmed and lower-cased.
 *
 * Country-code inference, leading-zero rewriting and fuzzy matching are
 * deliberately not performed. Values must be exact after normalisation.
 */
final class PatientContactNormalizer
{
    public static function phone(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value);

        if (! is_string($digits) || $digits === '') {
            return null;
        }

        return $digits;
    }

    public static function email(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalised = mb_strtolower(trim($value));

        return $normalised === '' ? null : $normalised;
    }
}
