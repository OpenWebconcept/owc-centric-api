<?php

declare(strict_types=1);

namespace OWC\Centric;

use DI\Container;

/**
 * Link interfaces to their concretions.
 */

return [
    'api.clients' => function () {
        return new Support\Collection([]);
    },

    Contracts\TokenStore::class => function () {
        return function_exists('get_transient') ? new Auth\TransientTokenStore() : new Auth\ArrayTokenStore();
    },

    /**
     * Maatwerkview
     */
    Clients\Maatwerkview\Client::class => function (
        Container $container,
        ApiCredentials $credentials,
        ApiUrlCollection $endpoints,
        string $name = ''
    ) {
        // The Centric Dataplatform requires the client certificate on every request.
        if (! $credentials->hasCertificates()) {
            throw new \InvalidArgumentException(sprintf('Centric client "%s" has no client certificate configured.', $name));
        }

        $client = $container->make('http.client');
        $client->addSslCertificates(new Http\SslCertificatesStore(
            $credentials->getPublicCertificate(),
            $credentials->getPrivateCertificate(),
            $credentials->getSupplierCertificate()
        ));

        return new Clients\Maatwerkview\Client(
            $client,
            new Auth\OAuthAuthenticator($credentials, $endpoints, clone $client, $container->get(Contracts\TokenStore::class)),
            $endpoints,
            $name
        );
    },

    /**
     * HTTP clients
     */
    // Every client needs its own transport instance: WordPressRequestClient::addSslCertificates()
    // registers global WordPress hooks scoped to this instance.
    'http.client' => function (Container $container) {
        return $container->make(Http\WordPress\WordPressRequestClient::class);
    },
    Http\WordPress\WordPressRequestClient::class => function (Container $container) {
        return new Http\WordPress\WordPressRequestClient(
            $container->make('http.options')
        );
    },
    Http\Curl\CurlRequestClient::class => function (Container $container) {
        return new Http\Curl\CurlRequestClient(
            $container->make('http.options')
        );
    },

    'http.options' => function () {
        return new Http\RequestOptions([
            'timeout' => 15,
            'headers' => [
                'Accept' => 'application/json',
            ],
        ]);
    },

    /**
     * HTTP Message logging. Every request URL contains a BSN, so the FilterBsnProcessor is mandatory.
     */
    'message.logger.active' => false,
    'message.logger.detail' => Http\Logger\MessageDetail::URL_LOGGING,
    'message.logger.path' => dirname(__DIR__) . '/owc-centric-http-messages.json',
    'message.logger' => function (Container $container) {
        $logger = new \Monolog\Logger('owc_centric_http_log');

        $handler = new \Monolog\Handler\StreamHandler(
            $container->get('message.logger.path'),
            \Monolog\Level::Debug
        );

        $handler->setFormatter(new \Monolog\Formatter\JsonFormatter());
        $logger->pushHandler($handler);

        $logger->pushProcessor(new Http\Logger\LogDetailProcessor($container->get('message.logger.detail')));
        $logger->pushProcessor(new Http\Logger\FilterBsnProcessor());

        return $logger;
    },
];
