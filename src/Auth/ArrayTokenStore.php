<?php

declare(strict_types=1);

namespace OWC\Centric\Auth;

use OWC\Centric\Contracts\TokenStore;

/**
 * Keeps tokens for the duration of the current request only. Used outside of WordPress and in tests.
 */
class ArrayTokenStore implements TokenStore
{
    /** @var array<string, array{token: string, expires: int}> */
    protected array $tokens = [];

    public function get(string $key): ?string
    {
        $entry = $this->tokens[$key] ?? null;

        if ($entry === null || $entry['expires'] <= time()) {
            return null;
        }

        return $entry['token'];
    }

    public function set(string $key, string $token, int $ttl): void
    {
        $this->tokens[$key] = ['token' => $token, 'expires' => time() + $ttl];
    }

    public function delete(string $key): void
    {
        unset($this->tokens[$key]);
    }
}
