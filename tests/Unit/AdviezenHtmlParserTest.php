<?php

declare(strict_types=1);

use OWC\Centric\Entities\Advies;
use OWC\Centric\Support\AdviezenHtmlParser;

it('parses the adviezen table in document order', function () {
    $html = '<table><tr><th>Adviestype</th><th>Startdatum</th><th>Einddatum</th><th>Resultaat</th><th>Meer informatie</th></tr>'
        . '<tr><td>Welstand</td><td>2025-06-02</td><td>20-06-2025</td><td>Positief</td><td>Akkoord</td></tr>'
        . '<tr><td>Brandveiligheid</td><td>2025-06-10</td><td></td><td></td><td></td></tr></table>';

    $adviezen = (new AdviezenHtmlParser())->parse($html);

    expect($adviezen)->toHaveCount(2)
        ->and($adviezen[0])->toBeInstanceOf(Advies::class)
        ->and($adviezen[0]->Adviestype)->toBe('Welstand')
        ->and($adviezen[0]->Startdatum->format('Y-m-d'))->toBe('2025-06-02')
        ->and($adviezen[0]->Einddatum->format('Y-m-d'))->toBe('2025-06-20')
        ->and($adviezen[0]->Meer_informatie)->toBe('Akkoord')
        ->and($adviezen[1]->Adviestype)->toBe('Brandveiligheid')
        ->and($adviezen[1]->Resultaat)->toBeNull();
});

it('returns an empty list for empty or broken input', function (?string $html) {
    expect((new AdviezenHtmlParser())->parse($html))->toBe([]);
})->with([
    'null' => [null],
    'empty' => [''],
    'whitespace' => ['   '],
    'no table' => ['Geen adviezen'],
    'only a header' => ['<table><tr><th>Adviestype</th></tr></table>'],
    'garbage' => ['<table><tr><td'],
]);

it('only keeps text and never script content', function () {
    $html = '<table><tr><th>Adviestype</th><th>Resultaat</th></tr>'
        . '<tr><td><b>Welstand</b><script>alert(1)</script></td><td><a href="javascript:alert(1)" onclick="x()">Positief</a></td></tr></table>';

    $advies = (new AdviezenHtmlParser())->parse($html)[0];

    expect($advies->Adviestype)->toBe('Welstand')
        ->and($advies->Resultaat)->toBe('Positief')
        ->and(json_encode($advies->toArray()))->not->toContain('script')->not->toContain('javascript');
});

it('keeps markup-like text as text, to be escaped on output', function () {
    $html = '<table><tr><th>Adviestype</th></tr><tr><td>&lt;img src=x onerror=alert(1)&gt;</td></tr></table>';

    expect((new AdviezenHtmlParser())->parse($html)[0]->Adviestype)->toBe('<img src=x onerror=alert(1)>');
});

it('decodes a table that was stored HTML-encoded', function () {
    $html = '&lt;table&gt;&lt;tr&gt;&lt;th&gt;Adviestype&lt;/th&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;Welstand&lt;/td&gt;&lt;/tr&gt;&lt;/table&gt;';

    expect((new AdviezenHtmlParser())->parse($html)[0]->Adviestype)->toBe('Welstand');
});

it('falls back to the default column order without a header row', function () {
    $html = '<table><tr><td>Welstand</td><td>2025-06-02</td><td></td><td>Positief</td><td>Zie brief</td></tr></table>';

    $advies = (new AdviezenHtmlParser())->parse($html)[0];

    expect($advies->Adviestype)->toBe('Welstand')
        ->and($advies->Resultaat)->toBe('Positief')
        ->and($advies->Meer_informatie)->toBe('Zie brief');
});

it('handles non-ascii text and non-breaking spaces', function () {
    $html = "<table><tr><th>Adviestype</th></tr><tr><td>Brandweer\u{00A0}Zuid-West   Brabant – ééé</td></tr></table>";

    expect((new AdviezenHtmlParser())->parse($html)[0]->Adviestype)->toBe('Brandweer Zuid-West Brabant – ééé');
});
