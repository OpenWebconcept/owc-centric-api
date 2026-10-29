<?php

declare(strict_types=1);

namespace OWC\Centric\Http\Handlers;

use OWC\Centric\Http\Response;
use OWC\Centric\Http\Errors\ResourceNotFoundError;

class ResourceNotFoundHandler implements HandlerInterface
{
    public function handle(Response $response): Response
    {
        if ($response->getResponseCode() !== 404) {
            return $response;
        }

        throw ResourceNotFoundError::fromResponse($response);
    }
}
