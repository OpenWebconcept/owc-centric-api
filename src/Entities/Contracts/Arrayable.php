<?php

declare(strict_types=1);

namespace OWC\Centric\Entities\Contracts;

interface Arrayable
{
    /** @return array<mixed> */
    public function toArray(): array;
}
