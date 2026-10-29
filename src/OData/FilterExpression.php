<?php

declare(strict_types=1);

namespace OWC\Centric\OData;

use DateTimeZone;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Immutable OData $filter expression.
 *
 * Field names are validated and values are always rendered as OData literals, so user input
 * (e.g. a BSN or zaaknummer) can never change the structure of the filter (OData injection).
 * There is deliberately no way to add a raw, unescaped expression.
 */
final class FilterExpression
{
    private const FIELD_PATTERN = '/^[A-Za-z_][A-Za-z0-9_]{0,127}$/';

    private function __construct(
        private string $expression
    ) {
    }

    public static function eq(string $field, mixed $value): self
    {
        return self::comparison($field, 'eq', $value);
    }

    public static function ne(string $field, mixed $value): self
    {
        return self::comparison($field, 'ne', $value);
    }

    public static function gt(string $field, mixed $value): self
    {
        return self::comparison($field, 'gt', $value);
    }

    public static function ge(string $field, mixed $value): self
    {
        return self::comparison($field, 'ge', $value);
    }

    public static function lt(string $field, mixed $value): self
    {
        return self::comparison($field, 'lt', $value);
    }

    public static function le(string $field, mixed $value): self
    {
        return self::comparison($field, 'le', $value);
    }

    public static function and(self ...$expressions): self
    {
        return self::combine('and', $expressions);
    }

    public static function or(self ...$expressions): self
    {
        return self::combine('or', $expressions);
    }

    public function toString(): string
    {
        return $this->expression;
    }

    public function __toString(): string
    {
        return $this->expression;
    }

    public static function field(string $field): string
    {
        if (preg_match(self::FIELD_PATTERN, $field) !== 1) {
            throw new InvalidArgumentException(sprintf('Invalid OData field name "%s".', $field));
        }

        return $field;
    }

    public static function literal(mixed $value): string
    {
        return match (true) {
            is_null($value) => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            is_int($value) => (string) $value,
            is_float($value) => self::floatLiteral($value),
            is_string($value) => self::stringLiteral($value),
            $value instanceof DateTimeInterface => self::dateTimeLiteral($value),
            default => throw new InvalidArgumentException(sprintf('Unsupported OData literal of type "%s".', get_debug_type($value))),
        };
    }

    private static function comparison(string $field, string $operator, mixed $value): self
    {
        return new self(sprintf('%s %s %s', self::field($field), $operator, self::literal($value)));
    }

    /**
     * @param self[] $expressions
     */
    private static function combine(string $operator, array $expressions): self
    {
        if ($expressions === []) {
            throw new InvalidArgumentException(sprintf('Cannot combine zero expressions with "%s".', $operator));
        }

        if (count($expressions) === 1) {
            return $expressions[0];
        }

        return new self(implode(
            " {$operator} ",
            array_map(fn (self $expression) => '(' . $expression->toString() . ')', $expressions)
        ));
    }

    private static function stringLiteral(string $value): string
    {
        if (str_contains($value, "\0")) {
            throw new InvalidArgumentException('OData string literals cannot contain NUL bytes.');
        }

        // In OData a single quote inside a string literal is escaped by doubling it.
        return "'" . str_replace("'", "''", $value) . "'";
    }

    private static function floatLiteral(float $value): string
    {
        if (! is_finite($value)) {
            throw new InvalidArgumentException('OData numeric literals must be finite.');
        }

        // Locale independent, always with a dot as decimal separator.
        return rtrim(rtrim(sprintf('%.10F', $value), '0'), '.');
    }

    private static function dateTimeLiteral(DateTimeInterface $value): string
    {
        $utc = \DateTimeImmutable::createFromInterface($value)->setTimezone(new DateTimeZone('UTC'));

        return $utc->format('Y-m-d\TH:i:s\Z');
    }
}
