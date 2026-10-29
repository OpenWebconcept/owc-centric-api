<?php

declare(strict_types=1);

namespace OWC\Centric\Entities\Casts;

use DateTimeImmutable;
use DateTimeInterface;
use OWC\Centric\Entities\Entity;

/**
 * The exact date format of the Centric view is not yet known (see "Datatypes nagaan"), so ISO 8601
 * dates and date-times as well as Dutch notations (31-12-2025) are accepted. Anything else is null.
 */
class NullableDate extends AbstractCast
{
    /** Formats tried in order, after ISO 8601. */
    protected const FORMATS = ['!d-m-Y', '!d-m-Y H:i', '!d-m-Y H:i:s', '!d/m/Y'];

    public function __construct(
        protected string $format = 'Y-m-d'
    ) {
    }

    public function get(Entity $model, string $key, mixed $value): ?DateTimeImmutable
    {
        return static::parse($value);
    }

    public function serialize(string $name, mixed $value): mixed
    {
        return $value instanceof DateTimeInterface ? $value->format($this->format) : $value;
    }

    public static function parse(mixed $value): ?DateTimeImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value);
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        // OData Edm.Date / Edm.DateTimeOffset, e.g. 2025-03-01 or 2025-03-01T00:00:00Z.
        if (preg_match('/^\d{4}-\d{2}-\d{2}([T ][\d:.]+(Z|[+-]\d{2}:?\d{2})?)?$/', $value) === 1) {
            try {
                $date = new DateTimeImmutable($value);
            } catch (\Exception $e) {
                return null;
            }

            // Reject impossible dates such as 2025-02-30, which PHP would silently roll over.
            return $date->format('Y-m-d') === substr($value, 0, 10) ? $date : null;
        }

        foreach (static::FORMATS as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value);
            $errors = DateTimeImmutable::getLastErrors();

            if ($date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $date;
            }
        }

        return null;
    }
}
