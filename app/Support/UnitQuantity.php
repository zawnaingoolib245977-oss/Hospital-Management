<?php

namespace App\Support;

use App\Models\Medicine;

class UnitQuantity
{
    /** Explicit normalized matches. Units outside these sets retain decimals. */
    private const COUNTABLE = ['tablet', 'capsule', 'bottle', 'inhaler', 'sachet', 'tube'];

    private const MEASUREMENT = ['ml', 'milliliter', 'milliliters', 'millilitre', 'millilitres'];

    public static function classification(?string $unit): ?string
    {
        $normalized = self::normalize($unit);

        return in_array($normalized, self::COUNTABLE, true) ? 'integer'
            : (in_array($normalized, self::MEASUREMENT, true) ? 'decimal' : null);
    }

    public static function accepts(Medicine $medicine, mixed $quantity): bool
    {
        return self::classification($medicine->unit_of_measure) !== 'integer'
            || self::isWhole($quantity);
    }

    public static function isWhole(mixed $quantity): bool
    {
        return is_numeric($quantity) && floor((float) $quantity) === (float) $quantity;
    }

    public static function normalize(?string $unit): string
    {
        return strtolower(trim((string) preg_replace('/\s+/', ' ', $unit ?? '')));
    }
}
