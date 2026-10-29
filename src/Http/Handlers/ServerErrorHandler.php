<?php

declare(strict_types=1);

namespace OWC\Centric\Http\Handlers;

use OWC\Centric\Http\Response;
use OWC\Centric\Http\Errors\ServerError;

class ServerErrorHandler implements HandlerInterface
{
    public function handle(Response $response): Response
    {
        if (($response->getResponseCode() ?? 0) < 500) {
            return $response;
        }

        throw ServerError::fromResponse($response);
    }
}
