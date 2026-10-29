<?php

declare(strict_types=1);

namespace OWC\Centric;

use DI\Container;
use DI\ContainerBuilder;
use OWC\Centric\Contracts\Client;

/**
 * Registry of named clients, one per municipality (tenant). Shared globally through
 * $GLOBALS['centricApiClientManager'], comparable to the zgwApiClientManager of owc/zgw-api.
 */
class ApiClientManager
{
    protected Container $container;

    public function __construct()
    {
        $this->setupContainer();
    }

    public function container(): Container
    {
        return $this->container;
    }

    public function getClient(string $name): Client
    {
        return $this->buildClient($name);
    }

    public function hasClient(string $name): bool
    {
        return $this->container->get('api.clients')->has($name);
    }

    /**
     * @return string[]
     */
    public function getClientNames(): array
    {
        return array_keys($this->container->get('api.clients')->all());
    }

    /**
     * @param class-string<Client> $client
     */
    public function addClient(
        string $name,
        string $client,
        ApiCredentials $credentials,
        ApiUrlCollection $endpoints
    ): void {
        if (! class_exists($client)) {
            throw new \InvalidArgumentException("Unknown Client implementation");
        }

        $this->container->set($name . '.client', $client);
        $this->container->set($name . '.endpoints', $endpoints);
        $this->container->set($name . '.credentials', $credentials);

        $this->container->get('api.clients')->set($name, $client);
    }

    public function buildClient(string $name): Client
    {
        $client = $this->container->get($name . '.client');
        $endpoints = $this->container->get($name . '.endpoints');
        $credentials = $this->container->get($name . '.credentials');

        return $this->container->make($client, compact('credentials', 'endpoints', 'name'));
    }

    protected function setupContainer(): void
    {
        if (! empty($GLOBALS['centricApiClientManager'])) {
            $this->container = $GLOBALS['centricApiClientManager']->container();

            return;
        }

        $builder = new ContainerBuilder();
        $builder->addDefinitions(dirname(__DIR__) . '/config/container.php');
        $this->container = $builder->build();
        $GLOBALS['centricApiClientManager'] = $this;
    }
}
