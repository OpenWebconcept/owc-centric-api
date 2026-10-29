<?php

declare(strict_types=1);

namespace OWC\Centric\Contracts;

use OWC\Centric\ApiUrlCollection;
use OWC\Centric\Endpoints\Endpoint;
use OWC\Centric\Http\Errors\ServerError;
use OWC\Centric\Http\RequestClientInterface;
use OWC\Centric\Http\Errors\ResourceNotFoundError;

abstract class AbstractClient implements Client
{
    /**
     * Map of endpoint name => endpoint class.
     *
     * @var array<string, class-string<Endpoint>>
     */
    public const AVAILABLE_ENDPOINTS = [];

    /**
     * @var array<string, Endpoint>
     */
    protected array $container = [];

    public function __construct(
        protected RequestClientInterface $client,
        protected TokenAuthenticator $authenticator,
        protected ApiUrlCollection $apiUrlCollection,
        protected string $name = ''
    ) {
    }

    /**
     * @param array<int, mixed> $arguments
     */
    public function __call(string $name, array $arguments): Endpoint
    {
        if (isset(static::AVAILABLE_ENDPOINTS[$name])) {
            return $this->fetchFromContainer($name);
        }

        throw new \BadMethodCallException("Unknown method {$name}");
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getRequestClient(): RequestClientInterface
    {
        return $this->client;
    }

    public function setRequestClient(RequestClientInterface $client): self
    {
        $this->client = $client;
        $this->container = [];

        return $this;
    }

    public function getAuthenticator(): TokenAuthenticator
    {
        return $this->authenticator;
    }

    public function getApiUrlCollection(): ApiUrlCollection
    {
        return $this->apiUrlCollection;
    }

    public function supports(string $endpoint): bool
    {
        return isset(static::AVAILABLE_ENDPOINTS[$endpoint]);
    }

    protected function fetchFromContainer(string $key): Endpoint
    {
        if (empty($this->container[$key])) {
            $class = $this->validateEndpoint($key); // Throws exception when validation fails.

            $this->container[$key] = new $class($this);
        }

        return $this->container[$key];
    }

    /**
     * @return class-string<Endpoint>
     */
    protected function validateEndpoint(string $key): string
    {
        $class = static::AVAILABLE_ENDPOINTS[$key] ?? false;

        if (! $class) {
            throw new ResourceNotFoundError(sprintf('Available endpoint lookup of client "%s" failed. Endpoint defined by key "%s" does not exists.', get_class($this), $key));
        }

        if (! class_exists($class)) {
            throw new ServerError(sprintf('Available endpoint lookup of client "%s" failed. Class defined by key "%s" does not exists.', get_class($this), $key));
        }

        return $class;
    }
}
