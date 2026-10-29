<?php

declare(strict_types=1);

namespace OWC\Centric;

class ApiUrlCollection
{
    public const DEFAULT_PLATFORM_URL = 'https://dataplatform.centric.eu/cdp/clo';
    public const DEFAULT_API_VERSION = 'v1';
    public const DEFAULT_VIEW_NAME = '[apiportalv02].[Zaakoverview]';

    public function __construct(
        protected ?string $tokenEndpoint = null,
        protected ?string $baseUrl = null,
        protected string $viewName = self::DEFAULT_VIEW_NAME
    ) {
    }

    /**
     * Builds the OData base URL, e.g. https://dataplatform.centric.eu/cdp/clo/roo-portal/v1/odata.
     */
    public static function buildBaseUrl(
        string $tenant,
        string $platformUrl = self::DEFAULT_PLATFORM_URL,
        string $apiVersion = self::DEFAULT_API_VERSION
    ): string {
        return sprintf(
            '%s/%s/%s/odata',
            rtrim($platformUrl, '/'),
            trim($tenant, '/'),
            trim($apiVersion, '/')
        );
    }

    public function setTokenEndpoint(string $uri): self
    {
        $this->tokenEndpoint = $uri;

        return $this;
    }

    public function setBaseUrl(string $uri): self
    {
        $this->baseUrl = rtrim($uri, '/');

        return $this;
    }

    public function setViewName(string $viewName): self
    {
        $this->viewName = $viewName;

        return $this;
    }

    public function getTokenEndpoint(): ?string
    {
        return $this->tokenEndpoint;
    }

    public function getBaseUrl(): ?string
    {
        return $this->baseUrl;
    }

    public function getViewName(): string
    {
        return $this->viewName;
    }
}
