<?php

namespace OWC\Centric {

    use DI\Container;
    use OWC\Centric\Contracts\Client;

    function apiClientManager(): ApiClientManager
    {
        if (! isset($GLOBALS['centricApiClientManager']) || empty($GLOBALS['centricApiClientManager'])) {
            throw new \Exception("No Centric API Client Manager setup!");
        }

        return $GLOBALS['centricApiClientManager'];
    }

    function container(): Container
    {
        return apiClientManager()->container();
    }

    function resolve(string $name)
    {
        return apiClientManager()->container()->get($name);
    }

    function apiClient(string $name): Client
    {
        return apiClientManager()->getClient($name);
    }
}
