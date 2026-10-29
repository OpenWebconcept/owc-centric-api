<?php

declare(strict_types=1);

namespace OWC\Centric\Endpoints;

use OWC\Centric\Http\Response;
use OWC\Centric\Entities\Entity;
use OWC\Centric\OData\Paginator;
use OWC\Centric\Contracts\Client;
use OWC\Centric\OData\QueryBuilder;
use OWC\Centric\Support\Collection;
use OWC\Centric\Http\Handlers\Stack;
use OWC\Centric\Http\RequestOptions;
use OWC\Centric\OData\ODataResponse;
use OWC\Centric\Http\RequestClientInterface;
use OWC\Centric\Contracts\TokenAuthenticator;
use OWC\Centric\Http\Errors\UnauthenticatedError;

abstract class Endpoint
{
    protected RequestClientInterface $httpClient;
    protected TokenAuthenticator $authenticator;
    protected Stack $responseHandlers;

    /** @var class-string<Entity> */
    protected string $entityClass;

    public function __construct(
        protected Client $client
    ) {
        $this->httpClient = $client->getRequestClient();
        $this->authenticator = $client->getAuthenticator();
        $this->responseHandlers = Stack::create();
    }

    /**
     * GET request with the Bearer token. On a 401 the cached token is discarded and the
     * request is retried once with a new token.
     */
    protected function get(string $url): Response
    {
        try {
            return $this->handleResponse($this->httpClient->get($url, $this->buildRequestOptions()));
        } catch (UnauthenticatedError $e) {
            if ($e->getResponse()?->getResponseCode() !== 401) {
                throw $e;
            }

            $this->authenticator->invalidate();

            return $this->handleResponse($this->httpClient->get($url, $this->buildRequestOptions()));
        }
    }

    protected function fetch(string $url): ODataResponse
    {
        return ODataResponse::fromResponse($this->get($url));
    }

    /**
     * Retrieves all rows, following @odata.nextLink.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function fetchAll(string $url): array
    {
        return (new Paginator(fn (string $pageUrl) => $this->fetch($pageUrl)))->all($url);
    }

    protected function handleResponse(Response $response): Response
    {
        foreach ($this->responseHandlers->get() as $handler) {
            $response = $handler->handle($response);
        }

        return $response;
    }

    protected function buildRequestOptions(): RequestOptions
    {
        return new RequestOptions([
            'headers' => [
                'Authorization' => $this->authenticator->getAuthString(),
                'Accept' => 'application/json',
            ],
        ]);
    }

    protected function buildUrl(string $path, ?QueryBuilder $query = null): string
    {
        $baseUrl = (string) $this->client->getApiUrlCollection()->getBaseUrl();

        if ($baseUrl === '') {
            throw new \RuntimeException('No base URL configured for the Centric client.');
        }

        $url = rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
        $queryString = $query?->toQueryString() ?? '';

        return $queryString === '' ? $url : $url . '?' . $queryString;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     *
     * @return Collection<Entity>
     */
    protected function mapEntities(array $rows): Collection
    {
        return Collection::collect(array_map(fn (array $row) => $this->buildEntity($row), $rows));
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function buildEntity(array $data): Entity
    {
        $class = $this->entityClass;

        return new $class($data, $this->client);
    }
}
