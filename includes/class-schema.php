<?php

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Publisher-only Schema.org JSON-LD.
 *
 * WordPress must not invent @types, map business labels, choose specialties/
 * medicine systems, decide practicesAt vs employee, or infer graph edges.
 * It publishes schema/graph payloads from the Sondy API.
 */
final class Powr_Dir_Schema
{
    /**
     * @param array<string, mixed> $provider
     * @param array<string, mixed>|null $theme
     */
    public static function provider_json_ld(array $provider, ?array $theme = null): string
    {
        return self::json_ld_script(self::build_graph_document($provider, $theme));
    }

    /**
     * @param array<string, mixed> $location
     * @param array<string, mixed>|null $theme
     */
    public static function location_json_ld(array $location, ?array $theme = null): string
    {
        return self::json_ld_script(self::build_graph_document($location, $theme));
    }

    /**
     * @param array<string, mixed> $organization
     */
    public static function organization_json_ld(array $organization): string
    {
        return self::json_ld_script(self::build_graph_document($organization, null));
    }

    /**
     * @param array<string, mixed> $entity
     * @param array<string, mixed>|null $theme
     * @return array<string, mixed>
     */
    private static function build_graph_document(array $entity, ?array $theme): array
    {
        $main = self::entity_node_from_api($entity);
        if ($main === null) {
            return [];
        }

        $apiGraph = is_array($entity['graph'] ?? null) ? $entity['graph'] : [];
        $graphNodes = is_array($apiGraph['nodes'] ?? null) ? $apiGraph['nodes'] : [];
        $relationships = is_array($apiGraph['relationships'] ?? null) ? $apiGraph['relationships'] : [];
        $selfId = (string) ($entity['id'] ?? ($apiGraph['self']['id'] ?? ''));

        foreach ($relationships as $relationship) {
            if (! is_array($relationship)) {
                continue;
            }

            $linked = self::relationship_link($relationship, $graphNodes, $selfId);
            if ($linked === null) {
                continue;
            }

            $prop = $linked['property'];
            if (! isset($main[$prop])) {
                $main[$prop] = [];
            } elseif (! is_array($main[$prop]) || ! self::is_list((array) $main[$prop])) {
                $main[$prop] = [$main[$prop]];
            }

            $main[$prop][] = $linked['target'];
        }

        $nodes = [$main];

        if (is_array($theme) && isset($theme['schema']) && is_array($theme['schema'])) {
            $org = self::entity_node_from_api($theme);
            if ($org !== null) {
                $orgId = (string) ($org['@id'] ?? '');
                $exists = false;
                foreach ($nodes as $node) {
                    if ($orgId !== '' && ($node['@id'] ?? '') === $orgId) {
                        $exists = true;
                        break;
                    }
                }
                if (! $exists) {
                    $nodes[] = $org;
                }
            }
        }

        if (count($nodes) === 1) {
            return ['@context' => 'https://schema.org'] + $nodes[0];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => $nodes,
        ];
    }

    /**
     * @param array<string, mixed> $entity
     * @return array<string, mixed>|null
     */
    private static function entity_node_from_api(array $entity): ?array
    {
        $schema = is_array($entity['schema'] ?? null) ? $entity['schema'] : null;
        if ($schema === null) {
            return null;
        }

        $types = $schema['types'] ?? [];
        if (! is_array($types)) {
            return null;
        }

        $types = array_values(array_filter($types, static fn ($t) => is_string($t) && $t !== ''));
        $types = self::filter_never_as_type($types);
        if ($types === []) {
            return null;
        }

        $node = [
            '@type' => count($types) === 1 ? $types[0] : $types,
        ];

        $schemaId = trim((string) ($entity['schemaId'] ?? ''));
        if ($schemaId === '' && is_array($entity['graph']['self'] ?? null)) {
            $schemaId = trim((string) ($entity['graph']['self']['schemaId'] ?? ''));
        }
        if ($schemaId !== '') {
            $node['@id'] = $schemaId;
        }

        $url = trim((string) ($entity['url'] ?? ''));
        if ($url !== '') {
            $node['url'] = $url;
        }

        $name = trim((string) ($entity['name'] ?? ''));
        $credentials = trim((string) ($entity['credentials'] ?? ''));
        if ($name !== '') {
            $node['name'] = trim($name . ($credentials !== '' ? ' ' . $credentials : ''));
        }

        $image = trim((string) ($entity['photo'] ?? ''));
        if ($image !== '') {
            $node['image'] = $image;
        }

        $phone = Powr_Dir_Phone::display((string) ($entity['phone'] ?? $entity['schedulePhone'] ?? ''));
        if ($phone !== '') {
            $node['telephone'] = $phone;
        }

        $website = trim((string) ($entity['website'] ?? ''));
        if ($website !== '' && ! isset($node['url'])) {
            $node['url'] = $website;
        }

        $npi = trim((string) ($entity['npi'] ?? $entity['organizationNpi'] ?? ''));
        $props = is_array($schema['properties'] ?? null) ? $schema['properties'] : [];
        if ($npi !== '' && ! empty($props['usNPI'])) {
            $node['usNPI'] = $npi;
        }

        $jobTitle = trim((string) ($entity['jobTitle'] ?? ''));
        if ($jobTitle !== '' && ! empty($props['jobTitle'])) {
            $node['jobTitle'] = $jobTitle;
        }

        // medicalSpecialty is only valid on IndividualPhysician. medicineSystem is
        // never valid on a Person-family node (provider) -- only on MedicalOrganization-
        // family nodes (practice/location) -- confirmed against schema.org's validator.
        foreach (self::allowed_medical_enum_properties($types) as $enumKey => $allowed) {
            if (! $allowed) {
                continue;
            }
            $values = $schema[$enumKey] ?? [];
            if (is_array($values) && $values !== []) {
                $filtered = array_values(array_filter($values, 'is_string'));
                if ($filtered !== []) {
                    $node[$enumKey] = $filtered;
                }
            }
        }

        return self::compact($node);
    }

    /**
     * Determine which physician-domain enum properties (medicalSpecialty,
     * medicineSystem) are valid to emit for a node with these resolved @type values.
     *
     * medicalSpecialty is only valid on IndividualPhysician. medicineSystem is
     * never valid on a Person-family node (provider) -- only on MedicalOrganization-
     * family nodes (practice/location) -- confirmed against schema.org's validator.
     *
     * @param list<string> $types
     * @return array{medicalSpecialty: bool, medicineSystem: bool}
     */
    public static function allowed_medical_enum_properties(array $types): array
    {
        return [
            'medicalSpecialty' => in_array('IndividualPhysician', $types, true),
            'medicineSystem' => ! in_array('Person', $types, true),
        ];
    }

    /**
     * @param array<string, mixed> $relationship
     * @param array<string, mixed> $graphNodes
     * @return array{property: string, target: array<string, mixed>}|null
     */
    private static function relationship_link(array $relationship, array $graphNodes, string $selfId): ?array
    {
        $type = (string) ($relationship['type'] ?? '');
        $targetId = (string) ($relationship['target'] ?? '');
        $sourceId = (string) ($relationship['source'] ?? '');

        if ($type === '' || $targetId === '') {
            return null;
        }

        if ($selfId !== '' && $sourceId !== '' && $sourceId !== $selfId) {
            return null;
        }

        $property = match ($type) {
            'practices_at' => 'practicesAt',
            'employee_of' => 'worksFor',
            'affiliated_with' => 'affiliation',
            'has_location' => 'subOrganization',
            'location_of' => 'parentOrganization',
            'has_provider' => 'employee',
            default => null,
        };

        if ($property === null) {
            return null;
        }

        $targetNode = is_array($graphNodes[$targetId] ?? null) ? $graphNodes[$targetId] : null;
        $refId = trim((string) ($targetNode['schemaId'] ?? ''));
        if ($refId === '') {
            return null;
        }

        $ref = ['@id' => $refId];

        $linkedType = self::linked_node_type($targetNode);
        if ($linkedType !== null) {
            $ref['@type'] = $linkedType;
        }

        $name = trim((string) ($targetNode['name'] ?? ''));
        if ($name !== '') {
            $ref['name'] = $name;
        }
        $url = trim((string) ($targetNode['url'] ?? ''));
        if ($url !== '') {
            $ref['url'] = $url;
        }

        return [
            'property' => $property,
            'target' => self::compact($ref),
        ];
    }

    /**
     * Approved empty-fallback Schema.org class per graph entityType.
     * Matches ProviderTypeMap / PracticeTypeMap / OrganizationTypeMap empty defaults.
     */

    /**
     * Resolve @type for a linked graph node from API schemaTypes, with approved fallbacks.
     *
     * @param array<string, mixed> $targetNode
     * @return string|list<string>|null
     */
    public static function linked_node_type(array $targetNode): string|array|null
    {
        $schemaTypes = is_array($targetNode['schemaTypes'] ?? null) ? $targetNode['schemaTypes'] : [];
        $schemaTypes = array_values(array_filter($schemaTypes, static fn ($t) => is_string($t) && $t !== ''));
        $schemaTypes = self::filter_never_as_type($schemaTypes);
        if ($schemaTypes === []) {
            $entityType = trim((string) ($targetNode['entityType'] ?? ''));
            $fallback = self::fallback_type_for_entity($entityType);
            if ($fallback !== null) {
                $schemaTypes = [$fallback];
            }
        }

        if ($schemaTypes === []) {
            return null;
        }

        return count($schemaTypes) === 1 ? $schemaTypes[0] : $schemaTypes;
    }

    public static function fallback_type_for_entity(string $entityType): ?string
    {
        return match ($entityType) {
            'location' => 'LocalBusiness',
            'provider' => 'Person',
            'organization' => 'MedicalOrganization',
            default => null,
        };
    }

    /**
     * @param array<string, mixed> $document
     */
    private static function json_ld_script(array $document): string
    {
        $document = self::compact($document);
        if ($document === [] || ! isset($document['@context'])) {
            return '';
        }

        $json = wp_json_encode($document, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
        if (! is_string($json) || $json === '') {
            return '';
        }

        return '<script type="application/ld+json">' . $json . '</script>';
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private static function compact(array $data): array
    {
        $out = [];

        foreach ($data as $key => $value) {
            if ($value === null) {
                continue;
            }

            if (is_string($value)) {
                $value = trim($value);
                if ($value === '') {
                    continue;
                }
                $out[$key] = $value;
                continue;
            }

            if (! is_array($value)) {
                $out[$key] = $value;
                continue;
            }

            if ($value === []) {
                continue;
            }

            if (self::is_list($value)) {
                $items = [];
                foreach ($value as $item) {
                    if (is_string($item)) {
                        $item = trim($item);
                        if ($item !== '') {
                            $items[] = $item;
                        }
                        continue;
                    }
                    if (! is_array($item)) {
                        $items[] = $item;
                        continue;
                    }
                    $item = self::compact($item);
                    if ($item !== [] && ! self::is_type_only($item)) {
                        $items[] = $item;
                    }
                }
                if ($items === []) {
                    continue;
                }
                $out[$key] = count($items) === 1 ? $items[0] : $items;
                continue;
            }

            $nested = self::compact($value);
            if ($nested === [] || self::is_type_only($nested)) {
                continue;
            }
            $out[$key] = $nested;
        }

        return $out;
    }

    /**
     * @param array<mixed> $data
     */
    private static function is_list(array $data): bool
    {
        return $data !== [] && array_keys($data) === range(0, count($data) - 1);
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function is_type_only(array $data): bool
    {
        return count($data) === 1 && isset($data['@type']);
    }
    /**
     * Drop known Schema.org value-types that must never appear in @type.
     * Does not invent replacements — if nothing remains, caller emits no node.
     *
     * @param list<string> $types
     * @return list<string>
     */
    public static function filter_never_as_type(array $types): array
    {
        $never = ['PostalAddress', 'GeoCoordinates'];

        return array_values(array_filter(
            $types,
            static fn ($t) => is_string($t) && $t !== '' && ! in_array($t, $never, true)
        ));
    }

}
