<?php

declare(strict_types=1);

namespace OWC\Centric\Contracts;

interface TokenAuthenticator
{
    public function generateToken(): string;
    public function getAuthString(): string;

    /**
     * Forget the cached token, so the next call to generateToken() requests a new one.
     */
    public function invalidate(): void;
}
