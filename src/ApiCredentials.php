<?php

declare(strict_types=1);

namespace OWC\Centric;

/**
 * Centric provides a username, password, client ID and client secret, used to request
 * an OAuth token (password grant). Every request, including the token request, also
 * requires the client certificate.
 */
class ApiCredentials
{
    protected string $username = '';
    protected string $password = '';
    protected string $clientId = '';
    protected string $clientSecret = '';
    protected string $scope = '';

    protected string $publicCertificate;
    protected string $privateCertificate;
    protected string $supplierCertificate = '';

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function getClientId(): string
    {
        return $this->clientId;
    }

    public function getClientSecret(): string
    {
        return $this->clientSecret;
    }

    public function getScope(): string
    {
        return $this->scope;
    }

    public function hasCertificates(): bool
    {
        return isset($this->publicCertificate, $this->privateCertificate)
            && $this->publicCertificate !== ''
            && $this->privateCertificate !== '';
    }

    public function getPublicCertificate(): string
    {
        return $this->publicCertificate;
    }

    public function getPrivateCertificate(): string
    {
        return $this->privateCertificate;
    }

    public function getSupplierCertificate(): string
    {
        return $this->supplierCertificate;
    }

    public function setUsername(string $username): self
    {
        $this->username = $username;

        return $this;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;

        return $this;
    }

    public function setClientId(string $clientId): self
    {
        $this->clientId = $clientId;

        return $this;
    }

    public function setClientSecret(string $clientSecret): self
    {
        $this->clientSecret = $clientSecret;

        return $this;
    }

    public function setScope(string $scope): self
    {
        $this->scope = $scope;

        return $this;
    }

    public function setPublicCertificate(string $path): self
    {
        $this->publicCertificate = $path;

        return $this;
    }

    public function setPrivateCertificate(string $path): self
    {
        $this->privateCertificate = $path;

        return $this;
    }

    public function setSupplierCertificate(string $path): self
    {
        $this->supplierCertificate = $path;

        return $this;
    }

    public function __debugInfo(): array
    {
        return [
            'username' => '',
            'password' => '',
            'clientId' => '',
            'clientSecret' => '',
            'scope' => $this->scope,
            'publicCertificate' => '',
            'privateCertificate' => '',
            'supplierCertificate' => '',
        ];
    }
}
