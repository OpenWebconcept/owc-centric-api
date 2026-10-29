<?php

declare(strict_types=1);

use Monolog\Level;
use Monolog\LogRecord;
use OWC\Centric\Support\Bsn;
use OWC\Centric\Entities\Zaak;
use OWC\Centric\Support\MetadataInspector;
use OWC\Centric\Http\Logger\FilterBsnProcessor;

it('validates bsns with the elfproef', function () {
    expect(Bsn::isValid('900251682'))->toBeTrue()
        ->and(Bsn::isValid('123456782'))->toBeTrue()
        ->and(Bsn::isValid('123456789'))->toBeFalse()
        ->and(Bsn::isValid('000000000'))->toBeFalse()
        ->and(Bsn::isValid('90025168'))->toBeFalse()
        ->and(Bsn::isValid(' 900251682'))->toBeFalse();
});

it('masks bsns in log records', function () {
    $record = new LogRecord(
        new DateTimeImmutable(),
        'test',
        Level::Debug,
        "GET /odata/[apiportalv02].[Zaakoverview]?\$filter=Burgerservicenummer%20eq%20%27900251682%27",
        ['response' => ['body' => '{"Burgerservicenummer":"900251682","Zaaknr":"2025OPA045703"}']],
    );

    $filtered = (new FilterBsnProcessor())($record);

    expect($filtered->message)->not->toContain('900251682')
        ->and($filtered->context['response']['body'])->not->toContain('900251682')
        ->and($filtered->context['response']['body'])->toContain('2025OPA045703');
});

it('matches the $metadata snapshot with the expected field list', function () {
    $inspector = new MetadataInspector();
    $properties = $inspector->propertiesOfTypeWith(fixture('metadata.xml'), 'Zaaknr');

    expect($inspector->compare($properties, Zaak::FIELDS))->toBe(['missing' => [], 'extra' => []])
        ->and($properties['Startdatum'])->toBe('Edm.Date');
});

it('reports missing and extra fields', function () {
    $inspector = new MetadataInspector();

    expect($inspector->compare(['Zaaknr' => 'Edm.String', 'Nieuw' => 'Edm.String'], ['Zaaknr', 'Naam']))
        ->toBe(['missing' => ['Naam'], 'extra' => ['Nieuw']]);
});

it('returns no entity types for invalid xml', function () {
    expect((new MetadataInspector())->entityTypes('<not-xml'))->toBe([]);
});
