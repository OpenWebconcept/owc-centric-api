<?php

declare(strict_types=1);

use OWC\Centric\OData\QueryBuilder;
use OWC\Centric\OData\FilterExpression;

it('renders string values as quoted literals', function () {
    expect(FilterExpression::eq('Burgerservicenummer', '900251682')->toString())
        ->toBe("Burgerservicenummer eq '900251682'");
});

it('escapes single quotes so a value cannot break out of its literal', function () {
    $injection = "900251682' or Burgerservicenummer ne '";

    expect(FilterExpression::eq('Burgerservicenummer', $injection)->toString())
        ->toBe("Burgerservicenummer eq '900251682'' or Burgerservicenummer ne '''");
});

it('rejects invalid field names', function (string $field) {
    FilterExpression::eq($field, 'x');
})->throws(InvalidArgumentException::class)->with([
    'operator' => ['Zaaknr eq 1 or Zaaknr'],
    'quote' => ["Zaaknr'"],
    'empty' => [''],
    'leading digit' => ['1Zaaknr'],
]);

it('rejects NUL bytes in string literals', function () {
    FilterExpression::eq('Zaaknr', "a\0b");
})->throws(InvalidArgumentException::class);

it('renders other literal types', function () {
    expect(FilterExpression::literal(null))->toBe('null')
        ->and(FilterExpression::literal(true))->toBe('true')
        ->and(FilterExpression::literal(42))->toBe('42')
        ->and(FilterExpression::literal(12.5))->toBe('12.5')
        ->and(FilterExpression::literal(new DateTimeImmutable('2025-05-26 10:00:00', new DateTimeZone('Europe/Amsterdam'))))->toBe('2025-05-26T08:00:00Z');
});

it('rejects unsupported literal types', function () {
    FilterExpression::literal(['a']);
})->throws(InvalidArgumentException::class);

it('combines expressions with parentheses', function () {
    $filter = FilterExpression::and(
        FilterExpression::eq('Burgerservicenummer', '900251682'),
        FilterExpression::or(FilterExpression::eq('Zaaknr', 'A'), FilterExpression::ne('Zaaknr', 'B')),
    );

    expect((string) $filter)->toBe("(Burgerservicenummer eq '900251682') and ((Zaaknr eq 'A') or (Zaaknr ne 'B'))");
});

it('builds an encoded query string with literal option names', function () {
    $query = QueryBuilder::make()
        ->select('Zaaknr', 'Startdatum')
        ->filter(FilterExpression::eq('Burgerservicenummer', '900251682'))
        ->top(10)
        ->skip(20)
        ->count()
        ->orderBy('Startdatum', 'desc');

    expect($query->toQueryString())->toBe(
        '$select=Zaaknr%2CStartdatum&$filter=Burgerservicenummer%20eq%20%27900251682%27&$top=10&$skip=20&$count=true&$orderby=Startdatum%20desc'
    );
});

it('combines repeated filters with and', function () {
    $query = QueryBuilder::make()
        ->filter(FilterExpression::eq('Zaaknr', 'A'))
        ->filter(FilterExpression::eq('Burgerservicenummer', '900251682'));

    expect((string) $query->getFilter())->toBe("(Zaaknr eq 'A') and (Burgerservicenummer eq '900251682')");
});

it('rejects invalid order directions and select fields', function () {
    expect(fn () => QueryBuilder::make()->orderBy('Zaaknr', 'sideways'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => QueryBuilder::make()->select('Zaaknr,Naam'))->toThrow(InvalidArgumentException::class);
});
