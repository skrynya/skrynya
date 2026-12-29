<?php

namespace App\Http\Controllers\Container;

use App\Models\Storage\Container;
use App\Services\Containers\ContainerAccess;
use App\Services\Containers\ContainerLink;
use App\Services\Spatial\SpatialDimensions;
use App\Services\Spatial\SpatialPoseWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class ContainerLayoutController
{
    public function __construct(private ContainerAccess $access, private SpatialPoseWriter $writer) {}

    public function update(Request $request, int $organization, int $container): RedirectResponse
    {
        [$org, $permissions] = $this->access->resolve($request, 'edit');
        $row = DB::transaction(function () use ($request, $org, $permissions, $container): Container {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $row = Container::query()->forOrganization($org)->lockForUpdate()->findOrFail($container);
            if (SpatialDimensions::complete($row->dimension) === null) {
                throw ValidationException::withMessages(['layout' => __('container.layout_requires_dimensions')]);
            }
            $this->writer->save($org, $permissions, $row, $request->all());

            return $row;
        });

        return redirect()->to(ContainerLink::href($row, absolute: true, query: ['section' => 'layout']));
    }
}
