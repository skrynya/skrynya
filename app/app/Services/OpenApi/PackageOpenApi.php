<?php

namespace App\Services\OpenApi;

use Composer\InstalledVersions;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use ReflectionClass;
use stdClass;
use Symfony\Component\Yaml\Yaml;

final readonly class PackageOpenApi
{
    private const METHODS = ['get', 'post', 'put', 'patch', 'delete', 'options', 'head', 'trace'];

    public function __construct(private Router $router) {}

    /** @return array<string, stdClass> */
    public function documents(): array
    {
        $documents = [];
        $routes = $this->controllerRoutes();
        foreach (InstalledVersions::getInstalledPackages() as $package) {
            $installPath = InstalledVersions::getInstallPath($package);
            $root = $installPath === null ? false : realpath($installPath);
            if ($root === false) {
                continue;
            }
            $file = $this->specificationFile($root);
            if ($file === null) {
                continue;
            }
            $owned = array_values(array_filter($routes, fn (array $entry) => str_starts_with($entry['file'], $root.DIRECTORY_SEPARATOR)));
            if ($owned === []) {
                continue;
            }
            if (str_ends_with($file, '.json')) {
                $contents = file_get_contents($file);
                if ($contents === false) {
                    continue;
                }
                $document = json_decode($contents, flags: JSON_THROW_ON_ERROR);
            } else {
                $document = Yaml::parseFile($file, Yaml::PARSE_OBJECT_FOR_MAP);
            }
            if (! $document instanceof stdClass || ! isset($document->openapi, $document->paths) || ! $document->paths instanceof stdClass) {
                continue;
            }
            $paths = $this->registeredPaths($document, array_column($owned, 'route'));
            if ($paths === []) {
                continue;
            }
            $document->paths = (object) $paths;
            $document->servers = [(object) ['url' => rtrim(config('app.url'), '/')]];
            $document->info->description = trim(($document->info->description ?? '')."\n\nOnly registered Skrynya package routes are shown. Web session endpoints require the application's own session and CSRF protection; the standalone Swagger UI does not bypass these.");
            $documents[$package] = $document;
        }
        ksort($documents);

        return $documents;
    }

    private function specificationFile(string $root): ?string
    {
        foreach (['openapi.json', 'openapi.yaml', 'openapi.yml'] as $name) {
            $file = realpath($root.DIRECTORY_SEPARATOR.$name);
            if ($file !== false && str_starts_with($file, $root.DIRECTORY_SEPARATOR) && is_file($file)) {
                return $file;
            }
        }

        return null;
    }

    /** @return list<array{route: Route, file: string}> */
    private function controllerRoutes(): array
    {
        $routes = [];
        $files = [];
        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            $controller = $route->getControllerClass();
            if ($controller === null || ! class_exists($controller)) {
                continue;
            }
            $files[$controller] ??= (new ReflectionClass($controller))->getFileName();
            $file = $files[$controller];
            if (is_string($file) && ($path = realpath($file)) !== false) {
                $routes[] = ['route' => $route, 'file' => $path];
            }
        }

        return $routes;
    }

    /**
     * @param  list<Route>  $routes
     * @return array<string, stdClass>
     */
    private function registeredPaths(stdClass $document, array $routes): array
    {
        $paths = [];
        $prefix = $this->commonPrefix(array_keys((array) $document->paths));
        foreach ((array) $document->paths as $documented => $item) {
            if (! is_string($documented) || ! str_starts_with($documented, '/') || ! $item instanceof stdClass) {
                continue;
            }
            foreach (self::METHODS as $method) {
                $operation = $item->{$method} ?? null;
                if (! $operation instanceof stdClass) {
                    continue;
                }
                $route = $this->match($routes, $documented, $method);
                if ($route === null && $prefix !== '') {
                    $route = $this->match($routes, substr($documented, strlen($prefix)), $method);
                }
                if ($route === null) {
                    continue;
                }
                $actual = '/'.ltrim($route->uri(), '/');
                $paths[$actual] ??= (object) array_diff_key((array) $item, array_flip([...self::METHODS, 'servers']));
                $operation = clone $operation;
                $operation->servers = [(object) ['url' => $this->server($route)]];
                $this->security($document, $operation, $route);
                $paths[$actual]->{$method} = $operation;
            }
        }

        return $paths;
    }

    /** @param list<string> $paths */
    private function commonPrefix(array $paths): string
    {
        if (count($paths) < 2) {
            return '';
        }
        $common = explode('/', trim($paths[0], '/'));
        array_pop($common);
        foreach (array_slice($paths, 1) as $path) {
            $segments = explode('/', trim($path, '/'));
            array_pop($segments);
            $common = array_slice($common, 0, count($segments));
            foreach ($common as $i => $segment) {
                if ($segment !== $segments[$i] || str_contains($segment, '{')) {
                    $common = array_slice($common, 0, $i);
                    break;
                }
            }
        }

        return $common === [] ? '' : '/'.implode('/', $common);
    }

    /** @param list<Route> $routes */
    private function match(array $routes, string $path, string $method): ?Route
    {
        $matches = array_values(array_filter($routes, function (Route $route) use ($path, $method): bool {
            return in_array(strtoupper($method), $route->methods(), true)
                && str_ends_with('/'.ltrim($route->uri(), '/'), $path);
        }));
        // Don't guess between multiple mounts. Prefer an exact route if available.
        if (count($matches) > 1) {
            $matches = array_values(array_filter($matches, fn (Route $route) => '/'.ltrim($route->uri(), '/') === $path));
        }

        return count($matches) === 1 ? $matches[0] : null;
    }

    private function server(Route $route): string
    {
        $app = rtrim(config('app.url'), '/');
        $domain = $route->getDomain();
        if ($domain === null) {
            return $app;
        }
        $scheme = parse_url($app, PHP_URL_SCHEME) ?: 'https';
        $port = parse_url($app, PHP_URL_PORT);

        return $scheme.'://'.$domain.($port === null ? '' : ':'.$port);
    }

    private function security(stdClass $document, stdClass $operation, Route $route): void
    {
        $middleware = $route->gatherMiddleware();
        $scheme = match (true) {
            in_array('auth:sanctum', $middleware, true) => 'bearerAuth',
            in_array('auth', $middleware, true), in_array('auth:web', $middleware, true) => 'sessionAuth',
            default => null,
        };
        if ($scheme === null) {
            return;
        }
        $document->components ??= new stdClass;
        $document->components->securitySchemes ??= new stdClass;
        $document->components->securitySchemes->{$scheme} = $scheme === 'sessionAuth'
            ? (object) ['type' => 'apiKey', 'in' => 'cookie', 'name' => config('session.cookie'), 'description' => 'Authenticated web session; mutations also require CSRF protection.']
            : (object) ['type' => 'http', 'scheme' => 'bearer'];
        $operation->security = [(object) [$scheme => []]];
    }
}
