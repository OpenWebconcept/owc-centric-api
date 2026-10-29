<?php

declare(strict_types=1);

namespace OWC\Centric\WordPress;

use OWC\Centric\ApiCredentials;
use OWC\Centric\ApiClientManager;
use OWC\Centric\ApiUrlCollection;
use OWC\Centric\Support\ServiceProvider;
use OWC\Centric\Clients\Maatwerkview\Client as Maatwerkview;

/**
 * Registers the clients configured on the 'Centric API instellingen' page.
 */
class ClientProvider extends ServiceProvider
{
    public const OPTION_KEY = 'centric_api_settings';
    public const CLIENTS_KEY = 'centric-api-configured-clients';

    protected ApiClientManager $apiManager;

    public function boot(): void
    {
        $this->apiManager = $this->container->get(ApiClientManager::class);
    }

    public function register(): void
    {
        add_action('init', $this->initializeClients(...));
    }

    public function initializeClients(): void
    {
        $clients = (array) get_option(self::OPTION_KEY);
        $clients = $clients[self::CLIENTS_KEY] ?? [];

        if (empty($clients) || ! is_array($clients)) {
            return;
        }

        foreach ($clients as $clientConfig) {
            if (! is_array($clientConfig) || empty($clientConfig['name'])) {
                continue;
            }

            $this->registerClient($clientConfig);
        }
    }

    /** @param array<string, mixed> $config */
    protected function registerClient(array $config): void
    {
        $credentials = (new ApiCredentials())
            ->setUsername((string) ($config['username'] ?? ''))
            ->setPassword((string) ($config['password'] ?? ''))
            ->setClientId((string) ($config['client_id'] ?? ''))
            ->setClientSecret((string) ($config['client_secret'] ?? ''))
            ->setScope((string) ($config['scope'] ?? ''));

        $credentials = $this->handleCertificates($credentials, $config);

        $this->apiManager->addClient(
            (string) $config['name'],
            $this->getClientFqcn((string) ($config['client_type'] ?? 'maatwerkview')),
            $credentials,
            $this->getApiUrlCollection($config)
        );
    }

    /** @param array<string, mixed> $config */
    protected function handleCertificates(ApiCredentials $credentials, array $config): ApiCredentials
    {
        $clientName = (string) ($config['name'] ?? '');
        $public = (string) ($config['client_ssl_public_cert_file'] ?? '');
        $private = (string) ($config['client_ssl_private_cert_file'] ?? '');

        if ($public === '' || $private === '') {
            $this->setAdminNoticeError(sprintf('Centric client "%s": het clientcertificaat en de sleutel zijn verplicht.', $clientName));

            return $credentials;
        }

        if (! is_readable($public) || ! is_readable($private)) {
            $this->setAdminNoticeError(sprintf('Centric client "%s": een of beide certificaatbestanden zijn niet leesbaar.', $clientName));

            return $credentials;
        }

        $credentials->setPublicCertificate($public);
        $credentials->setPrivateCertificate($private);
        $credentials->setSupplierCertificate((string) ($config['client_ssl_supplier_cert_file'] ?? ''));

        return $credentials;
    }

    /** @param array<string, mixed> $config */
    protected function getApiUrlCollection(array $config): ApiUrlCollection
    {
        $platformUrl = (string) ($config['platform_url'] ?? '') ?: ApiUrlCollection::DEFAULT_PLATFORM_URL;
        $apiVersion = (string) ($config['api_version'] ?? '') ?: ApiUrlCollection::DEFAULT_API_VERSION;
        $viewName = (string) ($config['view_name'] ?? '') ?: ApiUrlCollection::DEFAULT_VIEW_NAME;

        return (new ApiUrlCollection())
            ->setTokenEndpoint((string) filter_var($config['token_endpoint'] ?? '', FILTER_SANITIZE_URL))
            ->setBaseUrl(ApiUrlCollection::buildBaseUrl((string) ($config['tenant'] ?? ''), $platformUrl, $apiVersion))
            ->setViewName($viewName);
    }

    /** @return class-string<\OWC\Centric\Contracts\Client> */
    protected function getClientFqcn(string $clientType): string
    {
        switch ($clientType) {
            case 'maatwerkview':
                return Maatwerkview::class;
        }

        throw new \InvalidArgumentException("Unknown client type");
    }

    private function setAdminNoticeError(string $message): void
    {
        add_action('admin_notices', function () use ($message) {
            echo '<div class="notice notice-error"><p>' . esc_html($message) . '</p></div>';
        });
    }
}
