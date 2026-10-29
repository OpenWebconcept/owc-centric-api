<?php

declare(strict_types=1);

use OWC\Centric\ApiCredentials;
use OWC\Centric\ApiClientManager;
use OWC\Centric\ApiUrlCollection;
use OWC\Centric\Auth\OAuthAuthenticator;
use OWC\Centric\Clients\Maatwerkview\Client;
use OWC\Centric\Http\Curl\CurlRequestClient;

use function OWC\Centric\apiClient;

beforeEach(function () {
    unset($GLOBALS['centricApiClientManager']);

    $this->manager = new ApiClientManager();
    $this->manager->container()->set('http.client', fn ($container) => $container->make(CurlRequestClient::class));
});

function credentials(bool $withCertificate = true): ApiCredentials
{
    $credentials = (new ApiCredentials())->setUsername('user')->setClientId('client');

    return $withCertificate
        ? $credentials->setPublicCertificate('/certs/client.crt')->setPrivateCertificate('/certs/client.key')
        : $credentials;
}

it('builds a registered client through the container', function () {
    $this->manager->addClient(
        'roosendaal',
        Client::class,
        credentials(),
        (new ApiUrlCollection())->setBaseUrl(ApiUrlCollection::buildBaseUrl('roo-portal'))
    );

    $client = apiClient('roosendaal');

    expect($client)->toBeInstanceOf(Client::class)
        ->and($client->getName())->toBe('roosendaal')
        ->and($client->getAuthenticator())->toBeInstanceOf(OAuthAuthenticator::class)
        ->and($client->getRequestClient())->toBeInstanceOf(CurlRequestClient::class)
        ->and($this->manager->getClientNames())->toBe(['roosendaal'])
        ->and($this->manager->hasClient('roosendaal'))->toBeTrue();
});

it('refuses to build a client without a client certificate', function () {
    $this->manager->addClient('zonder-certificaat', Client::class, credentials(false), new ApiUrlCollection());

    $this->manager->getClient('zonder-certificaat');
})->throws(InvalidArgumentException::class, 'no client certificate');

it('throws for an unknown client', function () {
    $this->manager->getClient('onbekend');
})->throws(\DI\NotFoundException::class);
