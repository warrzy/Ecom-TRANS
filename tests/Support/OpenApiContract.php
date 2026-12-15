<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

/**
 * Validation minimale des réponses de l'API contre docs/api/openapi.json
 * (sous-ensemble utilisé par le contrat : type, required, properties, items,
 * enum, const, allOf, $ref, types nullables). Échoue avec le chemin fautif.
 */
final class OpenApiContract
{
    /** @var array<string, mixed>|null */
    private static ?array $spec = null;

    /**
     * @return array<string, mixed>
     */
    public static function spec(): array
    {
        return self::$spec ??= json_decode((string) file_get_contents(base_path('docs/api/openapi.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Opérations documentées : ["GET /company/members", …].
     *
     * @return list<string>
     */
    public static function operations(): array
    {
        $ops = [];
        foreach (self::spec()['paths'] as $path => $item) {
            foreach (array_keys($item) as $method) {
                $ops[] = strtoupper($method).' '.$path;
            }
        }
        sort($ops);

        return $ops;
    }

    /**
     * @return list<string> erreurs (vide si conforme)
     */
    public static function validateResponse(string $method, string $path, int $status, mixed $body): array
    {
        $operation = self::spec()['paths'][$path][strtolower($method)] ?? throw new RuntimeException("Opération non documentée : {$method} {$path}");
        $response = $operation['responses'][(string) $status] ?? throw new RuntimeException("Statut {$status} non documenté pour {$method} {$path}");
        $response = self::resolve($response);
        $schema = $response['content']['application/json']['schema'] ?? null;

        return $schema === null ? [] : self::validate($schema, $body, '$');
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private static function resolve(array $node): array
    {
        while (isset($node['$ref'])) {
            [, , $section, $name] = explode('/', $node['$ref']);
            $node = self::spec()['components'][$section][$name];
        }

        return $node;
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return list<string>
     */
    private static function validate(array $schema, mixed $value, string $at): array
    {
        $schema = self::resolve($schema);

        if (isset($schema['allOf'])) {
            return array_merge(...array_map(fn (array $s) => self::validate($s, $value, $at), $schema['allOf']));
        }
        if (array_key_exists('const', $schema) && $value !== $schema['const']) {
            return ["{$at} : attendu ".json_encode($schema['const'])];
        }
        if (isset($schema['enum']) && ! in_array($value, $schema['enum'], true)) {
            return ["{$at} : valeur hors énumération (".json_encode($value).')'];
        }

        $types = (array) ($schema['type'] ?? []);
        if ($types !== [] && ! self::matchesType($types, $value)) {
            return ["{$at} : type ".implode('|', $types).' attendu, '.get_debug_type($value).' reçu'];
        }
        if ($value === null) {
            return [];
        }

        $errors = [];
        if (in_array('object', $types, true) && is_array($value)) {
            foreach ($schema['required'] ?? [] as $required) {
                if (! array_key_exists($required, $value)) {
                    $errors[] = "{$at}.{$required} : propriété requise absente";
                }
            }
            foreach ($schema['properties'] ?? [] as $name => $sub) {
                if (array_key_exists($name, $value)) {
                    $errors = array_merge($errors, self::validate($sub, $value[$name], "{$at}.{$name}"));
                }
            }
        }
        if (in_array('array', $types, true) && is_array($value) && isset($schema['items'])) {
            foreach (array_values($value) as $i => $item) {
                $errors = array_merge($errors, self::validate($schema['items'], $item, "{$at}[{$i}]"));
            }
        }

        return $errors;
    }

    /**
     * @param  list<string>  $types
     */
    private static function matchesType(array $types, mixed $value): bool
    {
        foreach ($types as $type) {
            $ok = match ($type) {
                'null' => $value === null,
                'string' => is_string($value),
                'integer' => is_int($value),
                'number' => is_int($value) || is_float($value),
                'boolean' => is_bool($value),
                'array' => is_array($value) && array_is_list($value),
                'object' => is_array($value) && ($value === [] || ! array_is_list($value)),
                default => false,
            };
            if ($ok) {
                return true;
            }
        }

        return false;
    }
}
