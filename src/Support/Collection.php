<?php

declare(strict_types=1);

namespace OWC\Centric\Support;

use Closure;
use Countable;
use ArrayIterator;
use IteratorAggregate;

/**
 * @template TValue
 *
 * @implements IteratorAggregate<int|string, TValue>
 */
class Collection implements IteratorAggregate, Countable
{
    /**
     * @param array<int|string, TValue> $data
     */
    final public function __construct(
        protected array $data = []
    ) {
    }

    /**
     * @param iterable<int|string, mixed> $data
     */
    public static function collect(iterable $data): static
    {
        return new static(is_array($data) ? $data : iterator_to_array($data));
    }

    public function get(int|string $key, mixed $default = null): mixed
    {
        return $this->has($key) ? $this->data[$key] : $default;
    }

    public function set(int|string $key, mixed $value): static
    {
        $this->data[$key] = $value;

        return $this;
    }

    public function has(int|string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    /** @return array<int|string, TValue> */
    public function all(): array
    {
        return $this->data;
    }

    public function push(mixed $item): static
    {
        $this->data[] = $item;

        return $this;
    }

    public function count(): int
    {
        return count($this->data);
    }

    public function isEmpty(): bool
    {
        return $this->data === [];
    }

    public function isNotEmpty(): bool
    {
        return ! $this->isEmpty();
    }

    public function first(?Closure $callback = null): mixed
    {
        foreach ($this->data as $key => $value) {
            if (! $callback || $callback($value, $key)) {
                return $value;
            }
        }

        return null;
    }

    public function filter(?Closure $predicate = null): static
    {
        return new static(array_values($predicate ? array_filter($this->data, $predicate) : array_filter($this->data)));
    }

    public function map(Closure $callback): static
    {
        return new static(array_map($callback, $this->data));
    }

    /**
     * Sorts by the value the callback returns. Null values are sorted last.
     */
    public function sortBy(Closure $callback, bool $descending = false): static
    {
        $data = $this->data;

        usort($data, function ($a, $b) use ($callback, $descending) {
            $left = $callback($a);
            $right = $callback($b);

            if ($left === null || $right === null) {
                return ($left === null) <=> ($right === null);
            }

            return $descending ? $right <=> $left : $left <=> $right;
        });

        return new static($data);
    }

    public function take(int $limit): static
    {
        return new static(array_slice($this->data, 0, $limit));
    }

    /** @return ArrayIterator<int|string, TValue> */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->data);
    }
}
