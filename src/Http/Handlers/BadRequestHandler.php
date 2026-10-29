<?php

declare(strict_types=1);

namespace OWC\Centric\Http\Handlers;

use OWC\Centric\Http\Response;
use OWC\Centric\Http\Errors\BadRequestError;

class BadRequestHandler implements HandlerInterface
{
    public function handle(Response $response): Response
    {
        if ($response->getResponseCode() !== 400) {
            return $response;
        }

        throw BadRequestError::fromResponse($response);
    }
}
