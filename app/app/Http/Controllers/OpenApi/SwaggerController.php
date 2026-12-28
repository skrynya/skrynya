<?php

namespace App\Http\Controllers\OpenApi;

use App\Services\OpenApi\MobileOpenApi;
use App\Services\OpenApi\PackageOpenApi;
use Illuminate\Http\JsonResponse;

final readonly class SwaggerController
{
    public function __construct(private PackageOpenApi $packages, private MobileOpenApi $mobile) {}

    public function config(): JsonResponse
    {
        abort_unless(app()->isLocal(), 404);
        $urls = [];
        $base = rtrim(config('app.url'), '/');
        foreach ($this->mobile->modules() as $module => $name) {
            $urls[] = [
                'name' => $name,
                'url' => $base.route('openapi.module', ['module' => $module], absolute: false),
            ];
        }
        $primary = $urls[0]['name'] ?? 'Skrynya · All modules';
        foreach ($this->packages->documents() as $package => $document) {
            [$vendor, $name] = explode('/', $package, 2);
            $urls[] = [
                'name' => $document->info->title.' ('.$package.')',
                'url' => $base.route('openapi.package', ['vendor' => $vendor, 'package' => $name], absolute: false),
            ];
        }

        $urls[] = ['name' => 'Skrynya · All modules', 'url' => '/openapi/openapi.json'];

        return response()->json(['urls' => $urls, 'urls.primaryName' => $primary])->header('Cache-Control', 'no-store');
    }

    public function module(string $module): JsonResponse
    {
        abort_unless(app()->isLocal(), 404);
        $document = $this->mobile->document($module);
        abort_if($document === null, 404);

        return response()->json($document)->header('Cache-Control', 'no-store');
    }

    public function package(string $vendor, string $package): JsonResponse
    {
        abort_unless(app()->isLocal(), 404);
        $document = $this->packages->documents()[$vendor.'/'.$package] ?? null;
        abort_if($document === null, 404);

        return response()->json($document)->header('Cache-Control', 'no-store');
    }
}
