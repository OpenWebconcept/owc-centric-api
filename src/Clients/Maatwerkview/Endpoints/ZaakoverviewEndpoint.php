<?php

declare(strict_types=1);

namespace OWC\Centric\Clients\Maatwerkview\Endpoints;

use OWC\Centric\Support\Bsn;
use OWC\Centric\Entities\Zaak;
use OWC\Centric\Endpoints\Endpoint;
use OWC\Centric\OData\QueryBuilder;
use OWC\Centric\Support\Collection;
use OWC\Centric\OData\FilterExpression;

/**
 * The service account can probably read every zaak in the view. Every query on this endpoint is
 * therefore filtered server-side on BSN, and rows that do not belong to that BSN are discarded
 * afterwards as well, in case the view ever ignores or mangles the filter.
 */
class ZaakoverviewEndpoint extends Endpoint
{
    public const BSN_FIELD = 'Burgerservicenummer';
    public const ZAAKNUMMER_FIELD = 'Zaaknr';

    protected string $entityClass = Zaak::class;

    /**
     * @param string[] $select Fields to retrieve, all fields when empty.
     *
     * @return Collection<Zaak>
     */
    public function forBsn(string $bsn, array $select = []): Collection
    {
        Bsn::assertValid($bsn);

        $query = QueryBuilder::make()->filter(FilterExpression::eq(self::BSN_FIELD, $bsn));

        return $this->query($bsn, $query, $select);
    }

    /**
     * @param string[] $select Fields to retrieve, all fields when empty.
     */
    public function find(string $bsn, string $zaaknummer, array $select = []): ?Zaak
    {
        Bsn::assertValid($bsn);

        if (trim($zaaknummer) === '') {
            return null;
        }

        $query = QueryBuilder::make()->filter(FilterExpression::and(
            FilterExpression::eq(self::BSN_FIELD, $bsn),
            FilterExpression::eq(self::ZAAKNUMMER_FIELD, $zaaknummer),
        ));

        return $this->query($bsn, $query, $select)
            ->first(fn (Zaak $zaak) => $zaak->zaaknummer() === $zaaknummer);
    }

    /**
     * Raw $metadata (CSDL XML) of the service, used to verify the field list of the view.
     */
    public function metadata(): string
    {
        return $this->get($this->buildUrl('$metadata'))->getBody();
    }

    /**
     * @param string[] $select
     *
     * @return Collection<Zaak>
     */
    protected function query(string $bsn, QueryBuilder $query, array $select): Collection
    {
        if ($select !== []) {
            // The BSN is always needed to verify each row belongs to the user.
            $query->select(self::BSN_FIELD, ...$select);
        }

        $rows = $this->fetchAll($this->buildUrl($this->viewPath(), $query));

        /** @var Collection<Zaak> $zaken */
        $zaken = $this->mapEntities($rows);

        return $zaken->filter(fn (Zaak $zaak) => $zaak->belongsTo($bsn));
    }

    protected function viewPath(): string
    {
        return $this->client->getApiUrlCollection()->getViewName();
    }
}
