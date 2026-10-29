<?php

declare(strict_types=1);

namespace OWC\Centric\Contracts;

use OWC\Centric\ApiUrlCollection;
use OWC\Centric\Endpoints\Endpoint;
use OWC\Centric\Http\RequestClientInterface;

/**
 * @method \OWC\Centric\Clients\Maatwerkview\Endpoints\ZaakoverviewEndpoint zaakoverview()
 */
interface Client
{
    /**
     * @param array<int, mixed> $arguments
     */
    public function __call(string $name, array $arguments): Endpoint;
    public function getName(): string;
    public function getRequestClient(): RequestClientInterface;
    public function getAuthenticator(): TokenAuthenticator;
    public function getApiUrlCollection(): ApiUrlCollection;
    public function supports(string $endpoint): bool;
}
