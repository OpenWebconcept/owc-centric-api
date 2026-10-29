<?php

declare(strict_types=1);

namespace OWC\Centric\Entities\Casts;

use OWC\Centric\Entities\Entity;

/**
 * Interprets indicator fields (J/N, Ja/Nee, true/false, 1/0). Any other non-empty text counts as true,
 * since the values follow the CLO configuration and are not a fixed list.
 */
class Indication extends AbstractCast
{
    protected const FALSE_VALUES = ['', '0', 'n', 'nee', 'no', 'false', 'onwaar'];

    public function get(Entity $model, string $key, mixed $value): ?bool
    {
        if (is_null($value)) {
            return null;
        }

        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return (int) $value !== 0;
        }

        $value = strtolower(trim((string) $value));

        if (in_array($value, self::FALSE_VALUES, true)) {
            return false;
        }

        return true;
    }
}
