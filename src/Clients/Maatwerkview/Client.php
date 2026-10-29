<?php

declare(strict_types=1);

namespace OWC\Centric\Clients\Maatwerkview;

use OWC\Centric\Contracts\AbstractClient;
use OWC\Centric\Clients\Maatwerkview\Endpoints\ZaakoverviewEndpoint;

/**
 * Client for a municipality-specific view (maatwerkview) on the Centric Dataplatform, which
 * returns one row per zaak for a BSN. Currently only used by Roosendaal ([apiportalv02].[Zaakoverview]).
 *
 * @method ZaakoverviewEndpoint zaakoverview()
 */
class Client extends AbstractClient
{
    public const AVAILABLE_ENDPOINTS = [
        'zaakoverview' => ZaakoverviewEndpoint::class,
    ];
}
