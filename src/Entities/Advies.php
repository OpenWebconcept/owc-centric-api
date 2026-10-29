<?php

declare(strict_types=1);

namespace OWC\Centric\Entities;

use DateTimeImmutable;

/**
 * One row of the HTML table in the Adviezen field of the Zaakoverview view.
 *
 * @property ?string $Adviestype
 * @property ?DateTimeImmutable $Startdatum
 * @property ?DateTimeImmutable $Einddatum
 * @property ?string $Resultaat
 * @property ?string $Meer_informatie
 */
class Advies extends Entity
{
    public const FIELDS = [
        'Adviestype',
        'Startdatum',
        'Einddatum',
        'Resultaat',
        'Meer_informatie',
    ];

    protected array $casts = [
        'Startdatum' => Casts\NullableDate::class,
        'Einddatum' => Casts\NullableDate::class,
    ];
}
