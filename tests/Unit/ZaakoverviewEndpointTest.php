<?php

declare(strict_types=1);

use OWC\Centric\Entities\Zaak;
use OWC\Centric\ApiUrlCollection;
use OWC\Centric\Clients\Maatwerkview\Client;
use OWC\Centric\Tests\Fakes\FakeRequestClient;
use OWC\Centric\Http\Errors\UnauthenticatedError;
use OWC\Centric\Repositories\VergunningRepository;
use OWC\Centric\Tests\Fakes\StaticTokenAuthenticator;

const BASE_URL = 'https://dataplatform.centric.eu/cdp/clo/roo-portal/v1/odata';
const TEST_BSN = '900251682';

beforeEach(function () {
    $this->http = new FakeRequestClient();
    $this->auth = new StaticTokenAuthenticator();
    $this->client = new Client(
        $this->http,
        $this->auth,
        (new ApiUrlCollection())->setBaseUrl(BASE_URL)->setTokenEndpoint('https://example.test/token'),
        'roosendaal'
    );
});

it('builds the base url of a tenant', function () {
    expect(ApiUrlCollection::buildBaseUrl('roo-portal'))->toBe(BASE_URL);
});

it('retrieves the zaken of a bsn with a server-side filter', function () {
    $this->http->queue(200, fixture('zaakoverview-900251682.json'));

    $zaken = $this->client->zaakoverview()->forBsn(TEST_BSN);

    expect($zaken)->toHaveCount(2)
        ->and($zaken->first())->toBeInstanceOf(Zaak::class)
        ->and($this->http->requests[0]['url'])->toBe(
            BASE_URL . "/[apiportalv02].[Zaakoverview]?\$filter=Burgerservicenummer%20eq%20%27900251682%27"
        )
        ->and($this->http->requests[0]['options']->getHeader('Authorization'))->toBe('Bearer token-1');
});

it('always selects the bsn when selecting fields', function () {
    $this->http->queue(200, ['value' => []]);

    (new VergunningRepository($this->client))->forBsn(TEST_BSN);

    expect(urldecode($this->http->requests[0]['url']))->toContain('$select=Burgerservicenummer,Zaaknr,');
});

it('discards rows that belong to another bsn', function () {
    $this->http->queue(200, ['value' => [
        ['Burgerservicenummer' => TEST_BSN, 'Zaaknr' => 'A'],
        ['Burgerservicenummer' => '123456782', 'Zaaknr' => 'B'],
        ['Zaaknr' => 'C'],
    ]]);

    $zaken = $this->client->zaakoverview()->forBsn(TEST_BSN);

    expect(array_map(fn (Zaak $zaak) => $zaak->zaaknummer(), $zaken->all()))->toBe(['A']);
});

it('refuses an invalid bsn without sending a request', function (string $bsn) {
    expect(fn () => $this->client->zaakoverview()->forBsn($bsn))->toThrow(InvalidArgumentException::class)
        ->and($this->http->requests)->toBe([]);
})->with(['too short' => ['12345678'], 'not elfproef' => ['123456789'], 'injection' => ["900251682' or 1 eq 1"]]);

it('finds a single zaak by bsn and zaaknummer', function () {
    $this->http->queue(200, fixture('zaakoverview-900251682.json'));

    $zaak = $this->client->zaakoverview()->find(TEST_BSN, '2025OVO045426');

    expect($zaak?->zaaknummer())->toBe('2025OVO045426')
        ->and(urldecode($this->http->requests[0]['url']))->toContain("(Burgerservicenummer eq '900251682') and (Zaaknr eq '2025OVO045426')");
});

it('escapes the zaaknummer from the url', function () {
    $this->http->queue(200, ['value' => []]);

    expect($this->client->zaakoverview()->find(TEST_BSN, "x' or Zaaknr ne '"))->toBeNull()
        ->and(urldecode($this->http->requests[0]['url']))->toContain("(Zaaknr eq 'x'' or Zaaknr ne ''')");
});

it('retries once with a new token on a 401', function () {
    $this->http->queue(401, ['error' => ['code' => '401', 'message' => 'Token expired']]);
    $this->http->queue(200, ['value' => []]);

    $this->client->zaakoverview()->forBsn(TEST_BSN);

    expect($this->auth->invalidated)->toBe(1)
        ->and($this->http->requests[1]['options']->getHeader('Authorization'))->toBe('Bearer token-2');
});

it('does not retry more than once', function () {
    $this->http->queue(401, '');
    $this->http->queue(401, '');

    $this->client->zaakoverview()->forBsn(TEST_BSN);
})->throws(UnauthenticatedError::class);

it('does not retry on a 403', function () {
    $this->http->queue(403, '');

    expect(fn () => $this->client->zaakoverview()->forBsn(TEST_BSN))->toThrow(UnauthenticatedError::class)
        ->and($this->auth->invalidated)->toBe(0);
});

it('follows next links on the same host', function () {
    $this->http->queue(200, ['value' => [['Burgerservicenummer' => TEST_BSN, 'Zaaknr' => 'A']], '@odata.nextLink' => BASE_URL . '/next?$skiptoken=1']);
    $this->http->queue(200, ['value' => [['Burgerservicenummer' => TEST_BSN, 'Zaaknr' => 'B']]]);

    expect($this->client->zaakoverview()->forBsn(TEST_BSN))->toHaveCount(2)
        ->and($this->http->requests[1]['url'])->toBe(BASE_URL . '/next?$skiptoken=1');
});

it('refuses next links to another host', function () {
    $this->http->queue(200, ['value' => [], '@odata.nextLink' => 'https://evil.example/steal']);

    $this->client->zaakoverview()->forBsn(TEST_BSN);
})->throws(RuntimeException::class, 'another host');

it('includes the odata error message in exceptions', function () {
    $this->http->queue(500, ['error' => ['code' => 'InternalError', 'message' => 'View unavailable']]);

    $this->client->zaakoverview()->forBsn(TEST_BSN);
})->throws(\OWC\Centric\Http\Errors\ServerError::class, 'View unavailable');

it('requires a client that supports the zaakoverview endpoint', function () {
    expect($this->client->supports('zaakoverview'))->toBeTrue()
        ->and($this->client->supports('zaken'))->toBeFalse();
});
