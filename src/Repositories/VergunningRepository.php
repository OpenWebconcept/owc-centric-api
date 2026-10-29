<?php

declare(strict_types=1);

namespace OWC\Centric\Repositories;

use OWC\Centric\Entities\Zaak;
use OWC\Centric\Contracts\Client;
use OWC\Centric\Support\Collection;

/**
 * Retrieves the vergunningsaanvragen of a citizen. The display rules (no cancelled zaken, all
 * adviezen, summed leges) are already applied by the view, so this is a single request per page.
 */
class VergunningRepository
{
    public function __construct(
        protected Client $client
    ) {
        if (! $client->supports('zaakoverview')) {
            throw new \InvalidArgumentException(sprintf('Client "%s" does not support the zaakoverview endpoint.', $client->getName()));
        }
    }

    /**
     * @return Collection<Zaak>
     */
    public function forBsn(string $bsn): Collection
    {
        return $this->client->zaakoverview()->forBsn($bsn, Zaak::OVERVIEW_FIELDS);
    }

    public function find(string $bsn, string $zaaknummer): ?Zaak
    {
        return $this->client->zaakoverview()->find($bsn, $zaaknummer);
    }
}
