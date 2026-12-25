<?php

namespace Tests\Support;

use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Assert;
use stdClass;

/** Checks documented JSON structure against real HTTP responses (not a full JSON Schema validator). */
final class ApiContractShape
{
    public static function assert(TestResponse $response, string $path, string $method = 'get'): void
    {
        $root = dirname(base_path()).'/openapi/openapi.json';
        $spec = self::document($root);
        [$definition, $file] = self::resolve($spec['paths'][$path], $root);
        [$status, $file] = self::resolve($definition[$method]['responses'][(string) $response->getStatusCode()] ?? $definition[$method]['responses']['default'], $file);
        $schema = $status['content']['application/json']['schema'];
        $data = json_decode($response->getContent(), false, flags: JSON_THROW_ON_ERROR);
        Assert::assertSame([], self::errors($data, $schema, $file, '$'), strtoupper($method).' '.$path);
    }

    private static function document(string $file): array
    {
        return json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    }

    private static function resolve(array $schema, string $file): array
    {
        while (isset($schema['$ref'])) {
            [$relative, $key] = explode('#/', $schema['$ref'], 2);
            $file = dirname($file).'/'.$relative;
            $schema = self::document($file)[$key];
        }

        return [$schema, $file];
    }

    private static function errors(mixed $value, array $schema, string $file, string $path): array
    {
        [$schema, $file] = self::resolve($schema, $file);
        if (isset($schema['anyOf'])) {
            foreach ($schema['anyOf'] as $option) {
                if (self::errors($value, $option, $file, $path) === []) {
                    return [];
                }
            }

            return [$path.' does not match any documented option'];
        }
        $types = (array) ($schema['type'] ?? []);
        $type = match (true) {
            $value instanceof stdClass => 'object', is_array($value) => 'array', is_int($value) => 'integer', is_float($value) => 'number', is_bool($value) => 'boolean', is_null($value) => 'null', default => 'string',
        };
        if ($types !== [] && ! in_array($type, $types, true) && ! ($type === 'integer' && in_array('number', $types, true))) {
            return [$path.' is '.$type.', expected '.implode('|', $types)];
        }
        if (isset($schema['enum']) && ! in_array($value, $schema['enum'], true)) {
            return [$path.' is not a documented enum value'];
        }
        if (array_key_exists('const', $schema) && $value !== $schema['const']) {
            return [$path.' does not match documented constant'];
        }
        $errors = [];
        if ($type === 'object') {
            $values = get_object_vars($value);
            foreach ($schema['required'] ?? [] as $key) {
                if (! array_key_exists($key, $values)) {
                    $errors[] = $path.'.'.$key.' is missing';
                }
            }
            foreach ($values as $key => $child) {
                $rule = $schema['properties'][$key] ?? $schema['additionalProperties'] ?? true;
                if ($rule === false) {
                    $errors[] = $path.'.'.$key.' is undocumented';
                } elseif (is_array($rule)) {
                    array_push($errors, ...self::errors($child, $rule, $file, $path.'.'.$key));
                }
            }
        } elseif ($type === 'array' && isset($schema['items'])) {
            foreach ($value as $index => $child) {
                array_push($errors, ...self::errors($child, $schema['items'], $file, $path.'['.$index.']'));
            }
        }

        return $errors;
    }
}
