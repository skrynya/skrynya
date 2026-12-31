<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Responses\EditReturn;
use App\Models\Contracts\InventoryMediaOwner;
use App\Services\Catalog\CatalogAccess;
use App\Services\Catalog\CatalogDirectory;
use App\Services\Catalog\CatalogKind;
use App\Services\Catalog\CatalogWriter;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

abstract readonly class CatalogController
{
    public function __construct(private CatalogAccess $access, private CatalogDirectory $directory, private CatalogWriter $writer, private InventoryMedia $media) {}

    abstract protected function kind(): CatalogKind;

    public function index(Request $request): Response
    {
        $kind = $this->kind();
        [$org, $permissions] = $this->access->resolve($request, $kind);

        return Inertia::render('catalog/Index', $this->directory->index($request, $kind, $org, $permissions));
    }

    public function show(Request $request): Response
    {
        $kind = $this->kind();
        [$org, $permissions] = $this->access->resolve($request, $kind);

        return Inertia::render('catalog/Show', $this->directory->detail($request, $kind, $org, $permissions, (int) $request->route('record')));
    }

    public function store(Request $request): RedirectResponse
    {
        $kind = $this->kind();
        [$org, $permissions] = $this->access->resolve($request, $kind, 'create');
        $this->writer->save($kind, $org, $permissions, $request->all());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('catalog.created')]);

        return to_route($kind->value.'.organization', $org->id);
    }

    public function update(Request $request): RedirectResponse
    {
        $kind = $this->kind();
        [$org, $permissions] = $this->access->resolve($request, $kind, 'edit');
        $id = (int) $request->route('record');
        $this->writer->save($kind, $org, $permissions, $request->all(), $id);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('catalog.updated')]);

        return EditReturn::to($request, route($kind->value.'.show', ['organization' => $org->id, 'record' => $id]), [route($kind->value.'.index'), route($kind->value.'.organization', $org->id)]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $kind = $this->kind();
        [$org] = $this->access->resolve($request, $kind, 'delete');
        $this->writer->delete($kind, $org, (int) $request->route('record'));
        Inertia::flash('toast', ['type' => 'success', 'message' => __('catalog.deleted')]);

        return to_route($kind->value.'.organization', $org->id);
    }

    public function image(Request $request): StreamedResponse
    {
        $kind = $this->kind();
        [$org] = $this->access->resolve($request, $kind);
        abort_unless($kind->hasImage(), 404);

        $row = $this->directory->record($kind, $org, (int) $request->route('record'));
        abort_unless($row instanceof InventoryMediaOwner, 404);

        return $this->media->response($row, $request->route('field'));
    }
}
