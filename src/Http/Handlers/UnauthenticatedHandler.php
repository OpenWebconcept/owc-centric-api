<?php

declare(strict_types=1);

namespace OWC\Centric\Http\Handlers;

use OWC\Centric\Http\Response;
use OWC\Centric\Http\Errors\UnauthenticatedError;

class UnauthenticatedHandler implements HandlerInterface
{
    public function handle(Response $response): Response
    {
        if (! in_array($response->getResponseCode(), [401, 403])) {
            return $response;
        }

        throw UnauthenticatedError::fromResponse($response);
    }
}
