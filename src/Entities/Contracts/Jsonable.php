<?php

declare(strict_types=1);

namespace OWC\Centric\Entities\Contracts;

interface Jsonable
{
    public function toJson(int $flags = 0, int $depth = 512): string;
}
