<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\V1\EntityResource;
use App\Models\General\Person;
use App\Services\Inventory\InventoryMedia;
use App\Services\Persons\PersonAccess;
use App\Services\Persons\PersonDirectory;
use App\Services\Persons\PersonRelated;
use App\Services\Persons\PersonWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class PersonController
{
    public function __construct(private PersonAccess $access, private PersonDirectory $directory, private PersonWriter $writer, private InventoryMedia $media) {}

    public function index(Request $request, int $organization): JsonResponse
    {
        return response()->json($this->directory->index($request, $this->access->resolve($request, $organization), api: true));
    }

    public function show(Request $request, int $organization, int $person): JsonResponse
    {
        return response()->json($this->directory->show($request, $this->access->resolve($request, $organization), $person, api: true));
    }

    public function store(Request $request, int $organization): JsonResponse
    {
        return $this->write($request, $organization);
    }

    public function update(Request $request, int $organization, int $person): JsonResponse
    {
        return $this->write($request, $organization, $person);
    }

    private function write(Request $request, int $organization, ?int $person = null): JsonResponse
    {
        $org = $this->access->resolve($request, $organization, $person === null ? 'create' : 'edit');
        $record = $this->writer->save($org, $request->only(Person::WRITE_FIELDS), $person);

        return response()->json(['data' => EntityResource::present($record, detail: true),
            'capabilities' => $this->directory->capabilities($request->user()->organizationPermissionSet($org))], $person === null ? 201 : 200);
    }

    public function related(Request $request, int $organization, int $person, string $section, PersonRelated $related): JsonResponse
    {
        $org = $this->access->resolve($request, $organization);
        $row = Person::query()->forOrganization($org)->findOrFail($person);

        return response()->json($related->apiPage($row, $request->user()->organizationPermissionSet($org), $section));
    }

    public function image(Request $request, int $organization, int $person, string $field): StreamedResponse
    {
        $org = $this->access->resolve($request, $organization);

        return $this->media->response(Person::query()->forOrganization($org)->findOrFail($person), $field);
    }
}
