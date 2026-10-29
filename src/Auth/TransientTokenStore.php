<?php

declare(strict_types=1);

namespace OWC\Centric\Auth;

use OWC\Centric\Contracts\TokenStore;

class TransientTokenStore implements TokenStore
{
    public function get(string $key): ?string
    {
        $token = get_transient($key);

        return is_string($token) && $token !== '' ? $token : null;
    }

    public function set(string $key, string $token, int $ttl): void
    {
        set_transient($key, $token, $ttl);
    }

    public function delete(string $key): void
    {
        delete_transient($key);
    }
}
