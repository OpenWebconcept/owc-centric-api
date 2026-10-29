<?php

declare(strict_types=1);

namespace OWC\Centric\Entities\Casts;

use OWC\Centric\Entities\Entity;

abstract class AbstractCast implements CastsAttributes
{
    public function get(Entity $model, string $key, mixed $value): mixed
    {
        return $value;
    }

    public function serialize(string $name, mixed $value): mixed
    {
        return $value;
    }
}
