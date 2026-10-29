<?php

declare(strict_types=1);

namespace OWC\Centric\Tests\Fakes;

use OWC\Centric\Contracts\TokenAuthenticator;

class StaticTokenAuthenticator implements TokenAuthenticator
{
    public int $generated = 0;
    public int $invalidated = 0;

    public function generateToken(): string
    {
        return 'token-' . ++$this->generated;
    }

    public function getAuthString(): string
    {
        return 'Bearer ' . $this->generateToken();
    }

    public function invalidate(): void
    {
        $this->invalidated++;
    }
}
