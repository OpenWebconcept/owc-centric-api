<?php

declare(strict_types=1);

namespace OWC\Centric\Entities\Casts;

use OWC\Centric\Entities\Entity;

/**
 * It is not yet known whether Legesbedrag is a number or text, so both are supported:
 * 1234.5, "1234.50", "1.234,50" and "€ 1.234,50" all result in 1234.5.
 */
class Money extends AbstractCast
{
    public function get(Entity $model, string $key, mixed $value): ?float
    {
        return static::parse($value);
    }

    public static function parse(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return is_finite((float) $value) ? (float) $value : null;
        }

        if (! is_string($value)) {
            return null;
        }

        $value = preg_replace('/[^\d,.\-]/', '', $value) ?? '';

        if ($value === '' || $value === '-') {
            return null;
        }

        $lastComma = strrpos($value, ',');
        $lastDot = strrpos($value, '.');

        if ($lastComma !== false && ($lastDot === false || $lastComma > $lastDot)) {
            // Dutch notation: dots are thousand separators, the comma is the decimal separator.
            $value = str_replace(['.', ','], ['', '.'], $value);
        } else {
            $value = str_replace(',', '', $value);
        }

        return is_numeric($value) ? (float) $value : null;
    }
}
