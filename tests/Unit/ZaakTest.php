<?php

declare(strict_types=1);

use OWC\Centric\Entities\Zaak;
use OWC\Centric\Entities\Casts\Money;
use OWC\Centric\Entities\Casts\NullableDate;

function zaakFromFixture(int $index = 0): Zaak
{
    return new Zaak(json_decode(fixture('zaakoverview-900251682.json'), true)['value'][$index]);
}

it('knows the 37 fields of the view', function () {
    expect(Zaak::FIELDS)->toHaveCount(37)->and(array_unique(Zaak::FIELDS))->toHaveCount(37)
        ->and(array_diff(Zaak::OVERVIEW_FIELDS, Zaak::FIELDS))->toBe([]);
});

it('casts the fields of a zaak', function () {
    $zaak = zaakFromFixture();

    expect($zaak->zaaknummer())->toBe('2025OPA045703')
        ->and($zaak->Startdatum)->toBeInstanceOf(DateTimeImmutable::class)
        ->and($zaak->Startdatum->format('Y-m-d'))->toBe('2025-05-26')
        ->and($zaak->Einddatum)->toBeNull()
        ->and($zaak->Legesbedrag)->toBe(1234.5)
        ->and($zaak->Aantal_Bezwaren)->toBe(0)
        ->and($zaak->Indicatie_Opschorting)->toBeFalse()
        ->and($zaak->adviezen())->toHaveCount(2)
        ->and($zaak->isAfgerond())->toBeFalse()
        ->and(zaakFromFixture(1)->isAfgerond())->toBeTrue();
});

it('parses date notations', function (mixed $input, ?string $expected) {
    expect(NullableDate::parse($input)?->format('Y-m-d'))->toBe($expected);
})->with([
    'iso date' => ['2025-05-26', '2025-05-26'],
    'iso date-time' => ['2025-05-26T00:00:00Z', '2025-05-26'],
    'iso with offset' => ['2025-05-26T00:00:00+02:00', '2025-05-26'],
    'dutch' => ['26-05-2025', '2025-05-26'],
    'dutch with time' => ['26-05-2025 13:45', '2025-05-26'],
    'impossible date' => ['2025-02-30', null],
    'impossible dutch date' => ['30-02-2025', null],
    'garbage' => ['morgen', null],
    'empty' => ['', null],
    'null' => [null, null],
]);

it('parses amounts', function (mixed $input, ?float $expected) {
    expect(Money::parse($input))->toBe($expected);
})->with([
    'float' => [1234.5, 1234.5],
    'int' => [100, 100.0],
    'numeric string' => ['1234.50', 1234.5],
    'dutch' => ['1.234,50', 1234.5],
    'euro sign' => ['€ 1.234,50', 1234.5],
    'english thousands' => ['1,234.50', 1234.5],
    'only comma' => ['12,5', 12.5],
    'empty' => ['', null],
    'text' => ['n.v.t.', null],
    'null' => [null, null],
]);

it('only belongs to the matching bsn, also when the view returns a number', function () {
    $zaak = new Zaak(['Burgerservicenummer' => 12345672]);

    expect($zaak->bsn())->toBe('012345672')
        ->and($zaak->belongsTo('012345672'))->toBeTrue()
        ->and($zaak->belongsTo('900251682'))->toBeFalse()
        ->and((new Zaak([]))->belongsTo(''))->toBeFalse();
});

it('is only afgerond once the einddatum has been reached', function (?string $end, bool $expected) {
    $zaak = new Zaak(['Einddatum' => $end]);

    expect($zaak->isAfgerond(new DateTimeImmutable('2025-07-01')))->toBe($expected);
})->with([
    'past' => ['2025-06-30', true],
    'today' => ['2025-07-01', true],
    'future' => ['2025-07-02', false],
    'none' => [null, false],
]);

it('compares the einddatum with the current date by default', function () {
    expect((new Zaak(['Einddatum' => date('Y-m-d', strtotime('-2 days'))]))->isAfgerond())->toBeTrue()
        ->and((new Zaak(['Einddatum' => date('Y-m-d', strtotime('+2 days'))]))->isAfgerond())->toBeFalse();
});

it('determines opschorting and verlenging at a moment', function () {
    $zaak = new Zaak([
        'Indicatie_Opschorting' => 'N',
        'Opschorting_Start' => '2025-06-01',
        'Opschorting_Eind' => '2025-06-15',
        'Verlenging_AMvB_Start' => '2025-07-01',
    ]);

    expect($zaak->isOpgeschort(new DateTimeImmutable('2025-06-10')))->toBeTrue()
        ->and($zaak->isOpgeschort(new DateTimeImmutable('2025-06-16')))->toBeFalse()
        ->and($zaak->isVerlengd(new DateTimeImmutable('2025-06-30')))->toBeFalse()
        ->and($zaak->isVerlengd(new DateTimeImmutable('2025-07-02')))->toBeTrue()
        ->and($zaak->hasVerlenging())->toBeTrue()
        ->and($zaak->hasOntwerpbesluit())->toBeFalse()
        ->and((new Zaak(['Indicatie_Opschorting' => 'J']))->isOpgeschort())->toBeTrue();
});

it('keeps macros per entity class', function () {
    Zaak::macro('hello', fn () => 'zaak ' . $this->zaaknummer());

    expect(zaakFromFixture()->hello())->toBe('zaak 2025OPA045703')
        ->and(\OWC\Centric\Entities\Advies::hasMacro('hello'))->toBeFalse();

    Zaak::flushMacros();
});
