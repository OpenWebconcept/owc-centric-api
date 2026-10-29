<?php

declare(strict_types=1);

namespace OWC\Centric\Entities\Casts;

use OWC\Centric\Entities\Entity;

interface CastsAttributes
{
    public function get(Entity $model, string $key, mixed $value): mixed;

    public function serialize(string $name, mixed $value): mixed;
}
