<?php

declare(strict_types=1);

namespace OWC\Centric\OData;

use OWC\Centric\Http\Response;

class ODataResponse
{
    /**
     * @param array<int, array<string, mixed>> $value
     */
    public function __construct(
        protected array $value,
        protected ?string $context = null,
        protected ?int $count = null,
        protected ?string $nextLink = null
    ) {
    }

    public static function fromResponse(Response $response): self
    {
        return self::fromArray($response->getParsedJson());
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $value = is_array($data['value'] ?? null) ? $data['value'] : [];

        return new self(
            array_values(array_filter($value, 'is_array')),
            is_string($data['@odata.context'] ?? null) ? $data['@odata.context'] : null,
            isset($data['@odata.count']) && is_numeric($data['@odata.count']) ? (int) $data['@odata.count'] : null,
            is_string($data['@odata.nextLink'] ?? null) && $data['@odata.nextLink'] !== '' ? $data['@odata.nextLink'] : null,
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function value(): array
    {
        return $this->value;
    }

    public function context(): ?string
    {
        return $this->context;
    }

    public function count(): ?int
    {
        return $this->count;
    }

    public function nextLink(): ?string
    {
        return $this->nextLink;
    }

    public function hasNextLink(): bool
    {
        return $this->nextLink !== null;
    }
}
