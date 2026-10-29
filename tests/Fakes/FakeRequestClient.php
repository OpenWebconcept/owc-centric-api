<?php

declare(strict_types=1);

namespace OWC\Centric\Tests\Fakes;

use OWC\Centric\Http\Response;
use OWC\Centric\Http\RequestOptions;
use OWC\Centric\Http\SslCertificatesStore;
use OWC\Centric\Http\RequestClientInterface;

/**
 * Returns queued responses and records every request.
 */
class FakeRequestClient implements RequestClientInterface
{
    protected RequestOptions $options;

    /** @var Response[] */
    public array $responses = [];

    /** @var array<int, array{method: string, url: string, body: mixed, options: ?RequestOptions}> */
    public array $requests = [];

    public function __construct(?RequestOptions $options = null)
    {
        $this->options = $options ?? new RequestOptions([]);
    }

    public function queue(int $code, array|string $body): self
    {
        $this->responses[] = new Response([], ['code' => $code, 'message' => ''], is_array($body) ? json_encode($body) : $body);

        return $this;
    }

    public function setRequestOptions(RequestOptions $options): self
    {
        $this->options = $options;

        return $this;
    }

    public function getRequestOptions(): RequestOptions
    {
        return $this->options;
    }

    public function addSslCertificates(SslCertificatesStore $store): self
    {
        return $this;
    }

    public function get(string $url, ?RequestOptions $options = null): Response
    {
        return $this->record('GET', $url, null, $options);
    }

    public function post(string $url, mixed $body, ?RequestOptions $options = null): Response
    {
        return $this->record('POST', $url, $body, $options);
    }

    public function delete(string $url, ?RequestOptions $options = null): Response
    {
        return $this->record('DELETE', $url, null, $options);
    }

    protected function record(string $method, string $url, mixed $body, ?RequestOptions $options): Response
    {
        $this->requests[] = compact('method', 'url', 'body', 'options');

        if ($this->responses === []) {
            throw new \RuntimeException("No response queued for {$method} {$url}");
        }

        return array_shift($this->responses);
    }
}
