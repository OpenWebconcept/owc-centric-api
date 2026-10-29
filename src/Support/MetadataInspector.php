<?php

declare(strict_types=1);

namespace OWC\Centric\Support;

use DOMXPath;
use DOMElement;
use DOMDocument;

/**
 * Reads the properties of the entity types from an OData $metadata (CSDL) document, so the
 * field list and data types of a view can be compared with what this library expects.
 */
class MetadataInspector
{
    /**
     * @return array<string, array<string, string>> Entity type name => [property name => Edm type].
     */
    public function entityTypes(string $xml): array
    {
        if (trim($xml) === '') {
            return [];
        }

        $previous = libxml_use_internal_errors(true);

        try {
            $document = new DOMDocument();
            $loaded = $document->loadXML($xml, LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        if (! $loaded) {
            return [];
        }

        $xpath = new DOMXPath($document);
        $types = [];

        foreach ($xpath->query('//*[local-name()="EntityType"]') ?: [] as $entityType) {
            if (! $entityType instanceof DOMElement) {
                continue;
            }

            $properties = [];
            foreach ($xpath->query('./*[local-name()="Property"]', $entityType) ?: [] as $property) {
                if ($property instanceof DOMElement) {
                    $properties[$property->getAttribute('Name')] = $property->getAttribute('Type');
                }
            }

            $types[$entityType->getAttribute('Name')] = $properties;
        }

        return $types;
    }

    /**
     * Finds the entity type that contains the given field, e.g. 'Zaaknr'.
     *
     * @return array<string, string>
     */
    public function propertiesOfTypeWith(string $xml, string $field): array
    {
        foreach ($this->entityTypes($xml) as $properties) {
            if (isset($properties[$field])) {
                return $properties;
            }
        }

        return [];
    }

    /**
     * @param array<string, string> $actual Property name => Edm type.
     * @param string[] $expected
     *
     * @return array{missing: string[], extra: string[]}
     */
    public function compare(array $actual, array $expected): array
    {
        return [
            'missing' => array_values(array_diff($expected, array_keys($actual))),
            'extra' => array_values(array_diff(array_keys($actual), $expected)),
        ];
    }
}
