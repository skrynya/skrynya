<?php

namespace App\Services\OpenApi;

use Closure;
use LogicException;
use stdClass;

/** Resolve only the transitive components referenced by one module. */
final class OpenApiModuleBundle
{
    /** @var array<string, stdClass> */
    private array $documents = [];

    /** @param Closure(string): stdClass $read */
    public function __construct(private readonly stdClass $components, private readonly Closure $read) {}

    public function components(): stdClass
    {
        return $this->components;
    }

    public function rewrite(mixed $value, string $source): mixed
    {
        if (is_array($value)) {
            return array_map(fn ($child) => $this->rewrite($child, $source), $value);
        }
        if (! $value instanceof stdClass) {
            return $value;
        }
        $result = new stdClass;
        foreach ((array) $value as $key => $child) {
            $result->{$key} = $key === '$ref'
                ? $this->reference($child, $source)
                : $this->rewrite($child, $source);
        }

        return $result;
    }

    private function reference(string $reference, string $source): string
    {
        // The existing application contract keeps schemas, parameters and responses
        // in named JSON documents with top-level component keys.
        if (! preg_match('~^(?:\.\./(schemas|parameters|responses)/)?([a-z0-9-]+)\.json#/([a-zA-Z0-9_.-]+)$~D', $reference, $parts)) {
            throw new LogicException('Unsupported OpenAPI component reference: '.$reference);
        }
        $kind = $parts[1] !== '' ? $parts[1] : dirname($source);
        if (! in_array($kind, ['schemas', 'parameters', 'responses'], true)) {
            throw new LogicException('Invalid OpenAPI component reference: '.$reference);
        }
        $file = $kind.'/'.$parts[2].'.json';
        $key = $parts[3];
        $name = $parts[2].'.'.$key;
        $this->components->{$kind} ??= new stdClass;
        if (! property_exists($this->components->{$kind}, $name)) {
            $document = $this->documents[$file] ??= ($this->read)($file);
            $definition = $document->{$key} ?? throw new LogicException('Missing OpenAPI component: '.$reference);
            // Reserve before recursion so recursive schemas remain references, not loops.
            $this->components->{$kind}->{$name} = new stdClass;
            $this->components->{$kind}->{$name} = $this->rewrite($definition, $file);
        }

        return '#/components/'.$kind.'/'.$name;
    }
}
