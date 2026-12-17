<?php

declare(strict_types=1);

namespace OWC\Centric\Entities;

use DateTimeImmutable;
use OWC\Centric\Support\AdviezenHtmlParser;

/**
 * One row of the Zaakoverview maatwerkview: one zaak, with the joins and most of the display rules
 * already applied by Centric. Field names are those of the view, without prefix.
 *
 * @property ?string $Burgerservicenummer
 * @property ?string $Naam
 * @property ?string $Emailadres
 * @property ?string $Zaaknr
 * @property ?string $Zaaktype
 * @property ?string $Zaakomschrijving
 * @property ?string $Behandelaar
 * @property ?string $Locatie
 * @property ?string $Activiteit
 * @property ?string $Soort_Monument
 * @property ?string $Procedure
 * @property ?string $Vergunning_Nodig
 * @property ?DateTimeImmutable $Startdatum
 * @property ?DateTimeImmutable $Einddatum
 * @property ?string $Actuele_Status
 * @property ?DateTimeImmutable $Verzenddatum_Ontvangstbevestiging
 * @property ?string $Publ_Aanvraag
 * @property ?string $Publ_Besluit
 * @property ?string $Publ_Verlengen
 * @property ?bool $Indicatie_Opschorting
 * @property ?DateTimeImmutable $Opschorting_Start
 * @property ?DateTimeImmutable $Opschorting_Eind
 * @property ?DateTimeImmutable $Verlenging_AWB_Start
 * @property ?DateTimeImmutable $Verlenging_AWB_Eind
 * @property ?DateTimeImmutable $Verlenging_AMvB_Start
 * @property ?DateTimeImmutable $Verlenging_AMvB_Eind
 * @property ?DateTimeImmutable $Verzenddatum_Ontwerpbesluit
 * @property ?DateTimeImmutable $Publicatiedatum_Ontwerpbesluit
 * @property ?DateTimeImmutable $Einddatum_ter_inzage_legging_Ontwerpbesluit
 * @property ?string $Resultaat_Label
 * @property ?DateTimeImmutable $Resultaatdatum
 * @property ?string $Besluit
 * @property ?DateTimeImmutable $Einddatum_bezwaartermijn
 * @property ?int $Aantal_Bezwaren
 * @property ?float $Legesbedrag
 * @property ?string $Leges_Url
 * @property ?string $Adviezen
 */
class Zaak extends Entity
{
    /**
     * The 37 fields of the view, as communicated by Roosendaal. Verify against $metadata in phase 1.
     */
    public const FIELDS = [
        // Aanvrager
        'Burgerservicenummer',
        'Naam',
        'Emailadres',
        // Zaak
        'Zaaknr',
        'Zaaktype',
        'Zaakomschrijving',
        'Behandelaar',
        'Locatie',
        'Activiteit',
        'Soort_Monument',
        'Procedure',
        'Vergunning_Nodig',
        // Status en looptijd
        'Startdatum',
        'Einddatum',
        'Actuele_Status',
        'Verzenddatum_Ontvangstbevestiging',
        // Publicaties
        'Publ_Aanvraag',
        'Publ_Besluit',
        'Publ_Verlengen',
        // Opschorting en verlenging
        'Indicatie_Opschorting',
        'Opschorting_Start',
        'Opschorting_Eind',
        'Verlenging_AWB_Start',
        'Verlenging_AWB_Eind',
        'Verlenging_AMvB_Start',
        'Verlenging_AMvB_Eind',
        // Ontwerpbesluit
        'Verzenddatum_Ontwerpbesluit',
        'Publicatiedatum_Ontwerpbesluit',
        'Einddatum_ter_inzage_legging_Ontwerpbesluit',
        // Besluit en bezwaar
        'Resultaat_Label',
        'Resultaatdatum',
        'Besluit',
        'Einddatum_bezwaartermijn',
        'Aantal_Bezwaren',
        // Leges
        'Legesbedrag',
        'Leges_Url',
        // Adviezen
        'Adviezen',
    ];

    /**
     * Fields needed for the overview page. Excludes the large Adviezen field.
     */
    public const OVERVIEW_FIELDS = [
        'Burgerservicenummer',
        'Zaaknr',
        'Zaaktype',
        'Zaakomschrijving',
        'Locatie',
        'Startdatum',
        'Einddatum',
        'Actuele_Status',
        'Indicatie_Opschorting',
        'Opschorting_Start',
        'Opschorting_Eind',
        'Verlenging_AWB_Start',
        'Verlenging_AMvB_Start',
    ];

    protected array $casts = [
        'Startdatum' => Casts\NullableDate::class,
        'Einddatum' => Casts\NullableDate::class,
        'Verzenddatum_Ontvangstbevestiging' => Casts\NullableDate::class,
        'Indicatie_Opschorting' => Casts\Indication::class,
        'Opschorting_Start' => Casts\NullableDate::class,
        'Opschorting_Eind' => Casts\NullableDate::class,
        'Verlenging_AWB_Start' => Casts\NullableDate::class,
        'Verlenging_AWB_Eind' => Casts\NullableDate::class,
        'Verlenging_AMvB_Start' => Casts\NullableDate::class,
        'Verlenging_AMvB_Eind' => Casts\NullableDate::class,
        'Verzenddatum_Ontwerpbesluit' => Casts\NullableDate::class,
        'Publicatiedatum_Ontwerpbesluit' => Casts\NullableDate::class,
        'Einddatum_ter_inzage_legging_Ontwerpbesluit' => Casts\NullableDate::class,
        'Resultaatdatum' => Casts\NullableDate::class,
        'Einddatum_bezwaartermijn' => Casts\NullableDate::class,
        'Aantal_Bezwaren' => Casts\Integer::class,
        'Legesbedrag' => Casts\Money::class,
    ];

    /** @var Advies[]|null */
    protected ?array $parsedAdviezen = null;

    public function zaaknummer(): string
    {
        return $this->text('Zaaknr');
    }

    /**
     * The BSN of the aanvrager, normalized to 9 digits, in case the view returns it as a number.
     */
    public function bsn(): string
    {
        $bsn = preg_replace('/\D/', '', $this->text('Burgerservicenummer')) ?? '';

        return $bsn === '' ? '' : str_pad($bsn, 9, '0', STR_PAD_LEFT);
    }

    public function belongsTo(string $bsn): bool
    {
        return $bsn !== '' && hash_equals($this->bsn(), $bsn);
    }

    /**
     * The adviezen, parsed from the HTML table in the Adviezen field. Never contains raw HTML.
     *
     * @return Advies[]
     */
    public function adviezen(): array
    {
        if ($this->parsedAdviezen === null) {
            $this->parsedAdviezen = (new AdviezenHtmlParser())->parse($this->text('Adviezen'));
        }

        return $this->parsedAdviezen;
    }

    /**
     * Whether the zaak has ended at the given moment. An Einddatum in the future does not count.
     */
    public function isAfgerond(?DateTimeImmutable $at = null): bool
    {
        $end = $this->getValue('Einddatum');
        $at ??= new DateTimeImmutable('today');

        return $end instanceof DateTimeImmutable && $end->format('Y-m-d') <= $at->format('Y-m-d');
    }

    /**
     * Whether the zaak is suspended at the given moment, based on the indicator and the suspension period.
     */
    public function isOpgeschort(?DateTimeImmutable $at = null): bool
    {
        if ($this->getValue('Indicatie_Opschorting') === true) {
            return true;
        }

        return $this->isWithinPeriod('Opschorting_Start', 'Opschorting_Eind', $at);
    }

    /**
     * Whether the term of the zaak is extended at the given moment (Awb or AMvB).
     */
    public function isVerlengd(?DateTimeImmutable $at = null): bool
    {
        return $this->isWithinPeriod('Verlenging_AWB_Start', 'Verlenging_AWB_Eind', $at)
            || $this->isWithinPeriod('Verlenging_AMvB_Start', 'Verlenging_AMvB_Eind', $at);
    }

    /**
     * Whether the term of the zaak has ever been extended.
     */
    public function hasVerlenging(): bool
    {
        return $this->getValue('Verlenging_AWB_Start') instanceof DateTimeImmutable
            || $this->getValue('Verlenging_AMvB_Start') instanceof DateTimeImmutable;
    }

    public function hasOntwerpbesluit(): bool
    {
        foreach (['Verzenddatum_Ontwerpbesluit', 'Publicatiedatum_Ontwerpbesluit', 'Einddatum_ter_inzage_legging_Ontwerpbesluit'] as $field) {
            if ($this->getValue($field) instanceof DateTimeImmutable) {
                return true;
            }
        }

        return false;
    }

    protected function isWithinPeriod(string $startField, string $endField, ?DateTimeImmutable $at = null): bool
    {
        $start = $this->getValue($startField);
        $end = $this->getValue($endField);
        $at ??= new DateTimeImmutable('today');

        if (! $start instanceof DateTimeImmutable || $start > $at) {
            return false;
        }

        return ! $end instanceof DateTimeImmutable || $end >= $at;
    }
}
