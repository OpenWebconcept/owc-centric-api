<?php

declare(strict_types=1);

use OWC\Centric\ApiCredentials;
use OWC\Centric\ApiUrlCollection;
use OWC\Centric\Auth\ArrayTokenStore;
use OWC\Centric\Auth\OAuthAuthenticator;
use OWC\Centric\Tests\Fakes\FakeRequestClient;

function authenticator(FakeRequestClient $http, ArrayTokenStore $store, string $clientId = 'client'): OAuthAuthenticator
{
    return new OAuthAuthenticator(
        (new ApiCredentials())->setUsername('user')->setPassword('secret-password')->setClientId($clientId)->setClientSecret('client-secret'),
        (new ApiUrlCollection())->setTokenEndpoint('https://example.test/token'),
        $http,
        $store
    );
}

it('requests a token with the password grant and caches it', function () {
    $http = (new FakeRequestClient())->queue(200, ['access_token' => 'abc', 'expires_in' => 3600]);
    $auth = authenticator($http, new ArrayTokenStore());

    expect($auth->getAuthString())->toBe('Bearer abc')
        ->and($auth->generateToken())->toBe('abc')
        ->and($http->requests)->toHaveCount(1)
        ->and($http->requests[0]['url'])->toBe('https://example.test/token')
        ->and($http->requests[0]['body'])->toBe([
            'grant_type' => 'password',
            'username' => 'user',
            'password' => 'secret-password',
            'client_id' => 'client',
            'client_secret' => 'client-secret',
        ]);
});

it('requests a new token after invalidation', function () {
    $http = (new FakeRequestClient())
        ->queue(200, ['access_token' => 'first'])
        ->queue(200, ['access_token' => 'second']);
    $auth = authenticator($http, new ArrayTokenStore());

    $auth->generateToken();
    $auth->invalidate();

    expect($auth->generateToken())->toBe('second');
});

it('caches tokens per client', function () {
    $store = new ArrayTokenStore();
    $one = authenticator(new FakeRequestClient(), $store, 'one');
    $two = authenticator(new FakeRequestClient(), $store, 'two');

    expect($one->cacheKey())->not->toBe($two->cacheKey())
        ->and($one->cacheKey())->not->toContain('user')
        ->and(strlen($one->cacheKey()))->toBeLessThan(172);
});

it('throws when no token is received', function () {
    $http = (new FakeRequestClient())->queue(400, ['error' => 'invalid_grant']);

    authenticator($http, new ArrayTokenStore())->generateToken();
})->throws(RuntimeException::class, 'No access token');

it('hides credentials from debug output', function () {
    $credentials = (new ApiCredentials())->setPassword('secret-password')->setClientSecret('client-secret');

    expect(print_r($credentials, true))->not->toContain('secret-password')->not->toContain('client-secret');
});
