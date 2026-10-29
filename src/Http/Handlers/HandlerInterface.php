<?php

declare(strict_types=1);

namespace OWC\Centric\Http\Handlers;

use OWC\Centric\Http\Response;

interface HandlerInterface
{
    public function handle(Response $response): Response;
}
