<?php

declare(strict_types=1);

namespace OWC\Centric\Http;

use Exception;

class RequestError extends Exception
{
    protected ?Response $response = null;

    final public function __construct(string $message = '', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    public static function fromResponse(Response $response): static
    {
        try {
            $json = $response->getParsedJson();
            $error = is_array($json['error'] ?? null) ? $json['error'] : [];
            $message = sprintf(
                '%s "%s".',
                $error['code'] ?? ($json['title'] ?? ''),
                $error['message'] ?? ($json['detail'] ?? $json['error_description'] ?? '')
            );
            $status = (int) ($response->getResponseCode() ?? 0);
        } catch (\Throwable $e) {
            $message = 'A request error occurred. Additionally, no error message could be retrieved.';
            $status = 0;
        }

        $error = new static($message, $status);
        $error->setResponse($response);

        return $error;
    }

    public function setResponse(Response $response): self
    {
        $this->response = $response;

        return $this;
    }

    public function getResponse(): ?Response
    {
        return $this->response;
    }
}
