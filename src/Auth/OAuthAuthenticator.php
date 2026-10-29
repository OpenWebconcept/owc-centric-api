<?php

declare(strict_types=1);

namespace OWC\Centric\Auth;

use RuntimeException;
use OWC\Centric\ApiCredentials;
use OWC\Centric\ApiUrlCollection;
use OWC\Centric\Http\RequestOptions;
use OWC\Centric\Contracts\TokenStore;
use OWC\Centric\Http\RequestClientInterface;
use OWC\Centric\Contracts\TokenAuthenticator;

/**
 * OAuth 2.0 password grant against the token endpoint of the Centric Dataplatform.
 *
 * Tokens are valid for one hour. They are cached a little shorter than their lifetime, under a
 * key derived from the token endpoint, client ID and username. Unlike the Mozart and OpenWave
 * authenticators in owc/zgw-api, two configured clients therefore never share a cached token.
 */
class OAuthAuthenticator implements TokenAuthenticator
{
    public const TOKEN_KEY_PREFIX = 'owc_centric_token_';
    public const EXPIRATION_FALLBACK = 3600; // Centric tokens are valid for one hour.
    public const EXPIRATION_MARGIN = 300; // Refresh five minutes before the token expires.

    public function __construct(
        protected ApiCredentials $credentials,
        protected ApiUrlCollection $endpoints,
        protected RequestClientInterface $client,
        protected TokenStore $store
    ) {
    }

    public function getAuthString(): string
    {
        return sprintf('Bearer %s', $this->generateToken());
    }

    public function generateToken(): string
    {
        $cachedToken = $this->store->get($this->cacheKey());

        if ($cachedToken !== null) {
            return $cachedToken;
        }

        $tokenEndpoint = (string) $this->endpoints->getTokenEndpoint();

        if ($tokenEndpoint === '') {
            throw new RuntimeException('No token endpoint configured for the Centric client.');
        }

        $response = $this->client->post(
            $tokenEndpoint,
            $this->prepareRequestBody(),
            $this->prepareRequestOptions()
        );

        $body = $response->getParsedJson();
        $token = $body['access_token'] ?? '';

        if (! is_string($token) || $token === '') {
            throw new RuntimeException(sprintf(
                'No access token received from the Centric token endpoint (HTTP %s).',
                $response->getResponseCode() ?? 'unknown'
            ));
        }

        $this->store->set($this->cacheKey(), $token, $this->ttl((int) ($body['expires_in'] ?? 0)));

        return $token;
    }

    public function invalidate(): void
    {
        $this->store->delete($this->cacheKey());
    }

    public function cacheKey(): string
    {
        // Transient keys are limited to 172 characters, and should not contain the username in plain text.
        return self::TOKEN_KEY_PREFIX . hash('sha256', implode('|', [
            $this->endpoints->getTokenEndpoint(),
            $this->credentials->getClientId(),
            $this->credentials->getUsername(),
        ]));
    }

    protected function ttl(int $expiresIn): int
    {
        if ($expiresIn <= 0) {
            $expiresIn = self::EXPIRATION_FALLBACK;
        }

        return max(60, $expiresIn - self::EXPIRATION_MARGIN);
    }

    /** @return array<string, string> */
    protected function prepareRequestBody(): array
    {
        return array_filter([
            'grant_type' => 'password',
            'username' => $this->credentials->getUsername(),
            'password' => $this->credentials->getPassword(),
            'client_id' => $this->credentials->getClientId(),
            'client_secret' => $this->credentials->getClientSecret(),
            'scope' => $this->credentials->getScope(),
        ], fn ($value) => $value !== '');
    }

    protected function prepareRequestOptions(): RequestOptions
    {
        return new RequestOptions([
            'headers' => [
                'Content-Type' => 'application/x-www-form-urlencoded',
                'Accept' => 'application/json',
            ],
        ]);
    }
}
