<?php

namespace App\Services\OpenApi;

use Illuminate\Support\Str;
use LogicException;
use stdClass;

/** Build a selectable module from the existing modular OpenAPI source of truth. */
final class MobileOpenApi
{
    /** @return array<string, string> */
    public function modules(): array
    {
        $modules = [];
        foreach (array_keys($this->groups($this->read('openapi.json'))) as $key) {
            $modules[$key] = 'Skrynya · '.($key === 'auth' ? 'Authentication' : Str::headline($key));
        }

        return $modules;
    }

    public function document(string $module): ?stdClass
    {
        $root = $this->read('openapi.json');
        $paths = $this->groups($root)[$module] ?? null;
        if ($paths === null) {
            return null;
        }
        $bundle = new OpenApiModuleBundle($root->components ?? new stdClass, $this->read(...));
        $root->paths = new stdClass;
        $tags = [];
        $file = 'paths/'.$module.'.json';
        $source = $this->read($file);
        foreach ($paths as $path => $key) {
            $item = $source->{$key} ?? throw new LogicException('Missing OpenAPI path item: '.$key);
            $root->paths->{$path} = $bundle->rewrite($item, $file);
            foreach ((array) $item as $operation) {
                if ($operation instanceof stdClass) {
                    foreach ($operation->tags ?? [] as $tag) {
                        $tags[$tag] = true;
                    }
                }
            }
        }
        $root->components = $bundle->components();
        $root->tags = array_values(array_filter($root->tags ?? [], fn (stdClass $tag) => isset($tags[$tag->name])));
        $root->info->title = $this->modules()[$module];
        $root->info->description = 'Skrynya Mobile API module. Uses the same versioned endpoints and authorization as the complete API specification.';
        $root->servers = $this->servers($root->servers ?? []);

        return $root;
    }

    /** @return array<string, array<string, string>> */
    private function groups(stdClass $root): array
    {
        $groups = [];
        foreach ((array) $root->paths as $path => $reference) {
            if (! preg_match('~^paths/([a-z0-9-]+)\.json#/([a-zA-Z0-9_.-]+)$~D', $reference->{'$ref'} ?? '', $parts)) {
                throw new LogicException('Unsupported OpenAPI path reference: '.$path);
            }
            $groups[$parts[1]][$path] = $parts[2];
        }
        ksort($groups);

        return isset($groups['auth']) ? ['auth' => $groups['auth'], ...$groups] : $groups;
    }

    private function read(string $file): stdClass
    {
        $directory = realpath(dirname(base_path()).'/openapi');
        if ($directory === false || ! preg_match('~^(?:openapi\.json|(?:paths|schemas|parameters|responses)/[a-z0-9-]+\.json)$~D', $file)) {
            throw new LogicException('Invalid OpenAPI source.');
        }
        $path = realpath($directory.'/'.$file);
        if ($path === false || ! str_starts_with($path, $directory.DIRECTORY_SEPARATOR)) {
            throw new LogicException('Missing OpenAPI source: '.$file);
        }
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new LogicException('Could not read OpenAPI source: '.$file);
        }
        $document = json_decode($contents, flags: JSON_THROW_ON_ERROR);
        if (! $document instanceof stdClass) {
            throw new LogicException('Invalid OpenAPI document: '.$file);
        }

        return $document;
    }

    /**
     * @param  array<array-key,mixed>  $servers
     * @return array<array-key,mixed>
     */
    private function servers(array $servers): array
    {
        $domain = config('api.domain');
        if (! is_string($domain) || $domain === '') {
            return $servers;
        }
        $app = config('app.url');
        $scheme = parse_url($app, PHP_URL_SCHEME) ?: 'http';
        $port = parse_url($app, PHP_URL_PORT);
        $url = $scheme.'://'.$domain.($port === null ? '' : ':'.$port).'/api/v1';

        return [(object) ['url' => $url, 'description' => 'Configured development API'], ...$servers];
    }
}
