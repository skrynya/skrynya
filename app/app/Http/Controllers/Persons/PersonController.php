<?php

namespace App\Http\Controllers\Persons;

use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\PermissionNames;
use App\Http\Responses\EditReturn;
use App\Models\General\Person;
use App\Services\Inventory\InventoryMedia;
use App\Services\Persons\PersonAccess;
use App\Services\Persons\PersonDirectory;
use App\Services\Persons\PersonWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[PermissionGroup('persons', Person::DEFAULT_ICON, scope: PermissionScope::Organization)]
final readonly class PersonController
{
    public function __construct(private PersonAccess $access, private PersonDirectory $directory, private PersonWriter $writer, private InventoryMedia $media) {}

    #[Permission(PermissionNames::PERSONS_VIEW, scope: PermissionScope::Organization)]
    public function index(Request $request, ?int $organization = null): Response
    {
        return Inertia::render('persons/Index', $this->directory->index($request, $this->access->resolve($request, $organization)));
    }

    public function show(Request $request, int $organization, int $person): Response
    {
        return Inertia::render('persons/Show', $this->directory->show($request, $this->access->resolve($request, $organization), $person));
    }

    #[Permission(PermissionNames::PERSONS_CREATE, scope: PermissionScope::Organization)]
    public function store(Request $request, int $organization): RedirectResponse
    {
        $row = $this->writer->save($this->access->resolve($request, $organization, 'create'), $request->only(Person::WRITE_FIELDS));
        Inertia::flash('toast', ['type' => 'success', 'message' => __('person.created')]);

        return to_route('persons.show', [$organization, $row->id]);
    }

    #[Permission(PermissionNames::PERSONS_EDIT, scope: PermissionScope::Organization)]
    public function update(Request $request, int $organization, int $person): RedirectResponse
    {
        $this->writer->save($this->access->resolve($request, $organization, 'edit'), $request->only(Person::WRITE_FIELDS), $person);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('person.updated')]);
        $detail = route('persons.show', [$organization, $person]);
        $index = route('persons.organization', $organization);

        return EditReturn::to($request, $detail, [$index, route('persons.index')]);
    }

    public function image(Request $request, int $organization, int $person, string $field): StreamedResponse
    {
        $org = $this->access->resolve($request, $organization);

        return $this->media->response(Person::query()->forOrganization($org)->findOrFail($person), $field);
    }
}
