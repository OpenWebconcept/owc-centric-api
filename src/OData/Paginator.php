<?php

declare(strict_types=1);

namespace OWC\Centric\OData;

use Closure;
use RuntimeException;

/**
 * Follows @odata.nextLink until all pages are retrieved.
 *
 * A nextLink is only followed when it points to the same scheme and host as the first request,
 * so a manipulated response can never make us send the Bearer token and client certificate
 * to another host.
 */
class Paginator
{
    /**
     * @param Closure(string): ODataResponse $fetch
     */
    public function __construct(
        protected Closure $fetch,
        protected int $maxPages = 50
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(string $url): array
    {
        $rows = [];
        $origin = $this->origin($url);

        for ($page = 0; $page < $this->maxPages; $page++) {
            $response = ($this->fetch)($url);
            array_push($rows, ...$response->value());

            if (! $response->hasNextLink()) {
                return $rows;
            }

            $url = $this->resolveNextLink((string) $response->nextLink(), $origin);
        }

        throw new RuntimeException(sprintf('Stopped following @odata.nextLink after %d pages.', $this->maxPages));
    }

    protected function resolveNextLink(string $nextLink, string $origin): string
    {
        if (str_starts_with($nextLink, '/')) {
            return $origin . $nextLink;
        }

        if ($this->origin($nextLink) !== $origin) {
            throw new RuntimeException('Refusing to follow an @odata.nextLink to another host.');
        }

        return $nextLink;
    }

    protected function origin(string $url): string
    {
        $parts = parse_url($url);

        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            throw new RuntimeException('Cannot determine the origin of an OData URL.');
        }

        return strtolower($parts['scheme']) . '://' . strtolower($parts['host']) . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }
}
