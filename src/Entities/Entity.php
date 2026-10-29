<?php

declare(strict_types=1);

namespace OWC\Centric\Entities;

use Throwable;
use ArrayAccess;
use JsonSerializable;
use OWC\Centric\Contracts\Client;

/**
 * Raw API values are stored as-is; casts are applied when a value is read. A value the
 * cast cannot interpret (e.g. an unexpected date format) results in null, never in an exception.
 *
 * @implements ArrayAccess<string, mixed>
 */
abstract class Entity implements
    ArrayAccess,
    JsonSerializable,
    Contracts\Jsonable,
    Contracts\Arrayable
{
    use Traits\Macroable;
    use Traits\HasCastableAttributes;

    /** @var array<string, mixed> */
    protected array $data = [];

    /** @var array<string, string> */
    protected array $casts = [];

    /** @param array<string, mixed> $itemData */
    public function __construct(array $itemData, protected ?Client $client = null)
    {
        $this->hydrate($itemData);
    }

    public function __get(string $name): mixed
    {
        return $this->getValue($name);
    }

    public function __set(string $name, mixed $value): void
    {
        $this->setValue($name, $value);
    }

    public function __isset(string $name): bool
    {
        return $this->hasAttributeValue($name);
    }

    public function __debugInfo(): array
    {
        return ['data' => $this->data];
    }

    public function getValue(string $name, mixed $default = null): mixed
    {
        $value = $this->getAttributeValue($name, $default);

        if (! $this->hasCast($name)) {
            return $value;
        }

        try {
            return $this->getCaster($name)->get($this, $name, $value) ?? $default;
        } catch (Throwable $e) {
            return $default;
        }
    }

    public function setValue(string $name, mixed $value): void
    {
        $this->setAttributeValue($name, $value);
    }

    /**
     * Returns a trimmed string value, or an empty string when the value is empty or not scalar.
     */
    public function text(string $name): string
    {
        $value = $this->getAttributeValue($name);

        return is_scalar($value) ? trim((string) $value) : '';
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $data = [];
        foreach ($this->getAttributeNames() as $name) {
            $data[$name] = $this->serializeAttribute($name);
        }

        return $data;
    }

    /** @return array<string, mixed> */
    public function attributesToArray(): array
    {
        return $this->data;
    }

    public function jsonSerialize(): mixed
    {
        return $this->toArray();
    }

    public function toJson(int $flags = 0, int $depth = 512): string
    {
        return (string) json_encode($this, $flags, max(1, $depth));
    }

    public function client(): ?Client
    {
        return $this->client;
    }

    public function offsetExists(mixed $offset): bool
    {
        return $this->hasAttributeValue((string) $offset);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->getValue((string) $offset);
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->setValue((string) $offset, $value);
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->data[(string) $offset]);
    }

    protected function serializeAttribute(string $name): mixed
    {
        if (! $this->hasCast($name)) {
            return $this->getAttributeValue($name);
        }

        return $this->getCaster($name)->serialize($name, $this->getValue($name));
    }

    /** @param array<string, mixed> $data */
    protected function hydrate(array $data): void
    {
        foreach ($data as $name => $value) {
            $this->setValue((string) $name, $value);
        }
    }
}
