<?php

declare(strict_types=1);

namespace OWC\Centric\Support;

use DOMXPath;
use Throwable;
use DOMElement;
use DOMDocument;
use OWC\Centric\Entities\Advies;

/**
 * The Adviezen field of the view contains an HTML table as text, with one row per advies, ordered
 * by creation date. This parser only extracts the text content of the cells: the HTML itself is
 * never passed on, so it can't introduce XSS. An empty or broken table results in an empty list.
 */
class AdviezenHtmlParser
{
    /** Tables larger than this are ignored. */
    protected const MAX_LENGTH = 512000;

    /** Used when the table has no recognizable header row. */
    protected const DEFAULT_COLUMNS = ['Adviestype', 'Startdatum', 'Einddatum', 'Resultaat', 'Meer_informatie'];

    /**
     * @return Advies[]
     */
    public function parse(?string $html): array
    {
        $html = trim((string) $html);

        if ($html === '' || strlen($html) > self::MAX_LENGTH) {
            return [];
        }

        // The table may have been HTML-encoded once more when it was stored as text.
        if (stripos($html, '<table') === false && stripos($html, '&lt;table') !== false) {
            $html = html_entity_decode($html, ENT_QUOTES|ENT_HTML5, 'UTF-8');
        }

        try {
            return $this->parseTable($html);
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * @return Advies[]
     */
    protected function parseTable(string $html): array
    {
        $previous = libxml_use_internal_errors(true);

        try {
            $document = new DOMDocument();
            $loaded = $document->loadHTML(
                '<?xml encoding="UTF-8"><html><body>' . $html . '</body></html>',
                LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        if (! $loaded) {
            return [];
        }

        $xpath = new DOMXPath($document);

        // Never use the content of scripts and styles, not even as text.
        foreach (iterator_to_array($xpath->query('//script|//style|//template') ?: []) as $node) {
            $node->parentNode?->removeChild($node);
        }

        $table = ($xpath->query('//table') ?: null)?->item(0);

        if (! $table instanceof DOMElement) {
            return [];
        }

        // Only the rows of this table, not those of a nested table.
        $rows = array_values(array_filter(
            iterator_to_array($xpath->query('./tr|./thead/tr|./tbody/tr|./tfoot/tr', $table) ?: []),
            fn ($row) => $row instanceof DOMElement
        ));

        if ($rows === []) {
            return [];
        }

        $columns = $this->columnsFromHeader($xpath, $rows[0]);

        if ($columns !== null) {
            array_shift($rows);
        } else {
            $columns = self::DEFAULT_COLUMNS;
        }

        $adviezen = [];

        foreach ($rows as $row) {
            $cells = $this->cellTexts($xpath, $row, './td|./th');

            if (implode('', $cells) === '') {
                continue;
            }

            $data = [];
            foreach ($columns as $index => $field) {
                if ($field !== null && ($cells[$index] ?? '') !== '') {
                    $data[$field] = $cells[$index];
                }
            }

            if ($data !== []) {
                $adviezen[] = new Advies($data);
            }
        }

        return $adviezen;
    }

    /**
     * Maps the columns of the header row to Advies fields, or returns null if the row is not a header.
     *
     * @return array<int, string|null>|null
     */
    protected function columnsFromHeader(DOMXPath $xpath, DOMElement $row): ?array
    {
        $headers = $this->cellTexts($xpath, $row, './th');

        if ($headers === []) {
            $headers = $this->cellTexts($xpath, $row, './td');
        }

        $columns = array_map(fn (string $header) => $this->fieldForHeader($header), $headers);

        return array_filter($columns) === [] ? null : $columns;
    }

    protected function fieldForHeader(string $header): ?string
    {
        $header = strtolower(rtrim($header, ': '));

        return match (true) {
            str_contains($header, 'type') => 'Adviestype',
            str_contains($header, 'start') => 'Startdatum',
            str_contains($header, 'eind') => 'Einddatum',
            str_contains($header, 'resultaat') => 'Resultaat',
            str_contains($header, 'informatie'), str_contains($header, 'toelichting'), str_contains($header, 'opmerking') => 'Meer_informatie',
            default => null,
        };
    }

    /**
     * @return string[]
     */
    protected function cellTexts(DOMXPath $xpath, DOMElement $row, string $query): array
    {
        $texts = [];

        foreach ($xpath->query($query, $row) ?: [] as $cell) {
            $text = str_replace("\xC2\xA0", ' ', (string) $cell->textContent);
            $texts[] = trim((string) preg_replace('/\s+/u', ' ', $text));
        }

        return $texts;
    }
}
