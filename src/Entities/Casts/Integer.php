<?php

declare(strict_types=1);

namespace OWC\Centric\Entities\Casts;

use OWC\Centric\Entities\Entity;

class Integer extends AbstractCast
{
    public function get(Entity $model, string $key, mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if ((is_string($value) || is_float($value)) && is_numeric(trim((string) $value))) {
            return (int) trim((string) $value);
        }

        return null;
    }
}
