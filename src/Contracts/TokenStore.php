<?php

declare(strict_types=1);

namespace OWC\Centric\Contracts;

interface TokenStore
{
    public function get(string $key): ?string;
    public function set(string $key, string $token, int $ttl): void;
    public function delete(string $key): void;
}
