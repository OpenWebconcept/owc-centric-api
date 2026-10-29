<?php

declare(strict_types=1);

namespace OWC\Centric\Entities\Traits;

use OWC\Centric\Entities\Casts\CastsAttributes;

trait HasCastableAttributes
{
    public function getAttributeValue(string $name, mixed $default = null): mixed
    {
        return $this->data[$name] ?? $default;
    }

    public function setAttributeValue(string $name, mixed $value): void
    {
        $this->data[$name] = $value;
    }

    public function hasAttributeValue(string $name): bool
    {
        return isset($this->data[$name]);
    }

    /** @return string[] */
    public function getAttributeNames(): array
    {
        return array_keys($this->data);
    }

    protected function hasCast(string $name): bool
    {
        return isset($this->casts[$name]);
    }

    protected function getCaster(string $name): CastsAttributes
    {
        $caster = $this->casts[$name];

        if (strpos($caster, ':') === false) {
            return new $caster();
        }

        [$class, $constructorArg] = explode(':', $caster, 2);

        return new $class($constructorArg);
    }
}
