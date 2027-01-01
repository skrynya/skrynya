<?php

namespace App\Http\Controllers;

use App\Http\Responses\EditReturn;
use App\Services\BulkOperations\BulkEntity;
use App\Services\BulkOperations\BulkInventory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;

final readonly class BulkInventoryController
{
    public function __construct(private BulkInventory $inventory) {}

    public function web(Request $request): RedirectResponse
    {
        $entity = BulkEntity::from($request->route('entity'));
        $count = $this->inventory->mutate($request, $entity);
        Inertia::flash('toast', ['type' => 'success', 'message' => __($request->isMethod('DELETE') ? 'bulk_operations.deleted' : 'bulk_operations.updated', ['count' => $count])]);

        return EditReturn::to($request, route($entity->value.'.organization', $request->route('organization')), [route($entity->value.'.index')]);
    }

    public function api(Request $request): Response
    {
        $this->inventory->mutate($request, BulkEntity::from($request->route('entity')));

        return response()->noContent();
    }
}
