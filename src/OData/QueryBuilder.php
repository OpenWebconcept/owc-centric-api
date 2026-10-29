<?php

declare(strict_types=1);

namespace OWC\Centric\OData;

use InvalidArgumentException;

/**
 * Builds the OData system query options $select, $filter, $top, $skip, $count and $orderby.
 */
class QueryBuilder
{
    /** @var string[] */
    protected array $select = [];
    protected ?FilterExpression $filter = null;
    protected ?int $top = null;
    protected ?int $skip = null;
    protected bool $count = false;

    /** @var string[] */
    protected array $orderBy = [];

    public static function make(): self
    {
        return new self();
    }

    public function select(string ...$fields): self
    {
        foreach ($fields as $field) {
            $this->select[] = FilterExpression::field($field);
        }

        $this->select = array_values(array_unique($this->select));

        return $this;
    }

    /**
     * Sets the filter. Multiple calls are combined with "and".
     */
    public function filter(FilterExpression $filter): self
    {
        $this->filter = $this->filter ? FilterExpression::and($this->filter, $filter) : $filter;

        return $this;
    }

    public function top(int $top): self
    {
        if ($top < 0) {
            throw new InvalidArgumentException('$top must be zero or greater.');
        }

        $this->top = $top;

        return $this;
    }

    public function skip(int $skip): self
    {
        if ($skip < 0) {
            throw new InvalidArgumentException('$skip must be zero or greater.');
        }

        $this->skip = $skip;

        return $this;
    }

    public function count(bool $count = true): self
    {
        $this->count = $count;

        return $this;
    }

    public function orderBy(string $field, string $direction = 'asc'): self
    {
        $direction = strtolower($direction);

        if (! in_array($direction, ['asc', 'desc'], true)) {
            throw new InvalidArgumentException(sprintf('Invalid $orderby direction "%s".', $direction));
        }

        $this->orderBy[] = FilterExpression::field($field) . ' ' . $direction;

        return $this;
    }

    public function getFilter(): ?FilterExpression
    {
        return $this->filter;
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return array_filter([
            '$select' => implode(',', $this->select),
            '$filter' => $this->filter?->toString() ?? '',
            '$top' => $this->top !== null ? (string) $this->top : '',
            '$skip' => $this->skip !== null ? (string) $this->skip : '',
            '$count' => $this->count ? 'true' : '',
            '$orderby' => implode(',', $this->orderBy),
        ], fn (string $value) => $value !== '');
    }

    /**
     * The "$" of the option names is kept literal, the values are percent-encoded (RFC 3986).
     */
    public function toQueryString(): string
    {
        $parts = [];

        foreach ($this->toArray() as $option => $value) {
            $parts[] = $option . '=' . rawurlencode($value);
        }

        return implode('&', $parts);
    }
}
