<?php

namespace App\Http\Controllers\Container;

use App\Services\Containers\ContainerAccess;
use App\Services\Containers\ContainerLink;
use App\Services\Spatial\SpatialLayoutWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final readonly class ContainerLayoutController
{
    public function __construct(private ContainerAccess $access, private SpatialLayoutWriter $writer) {}

    public function update(Request $request, int $organization, int $container): RedirectResponse
    {
        [$org] = $this->access->resolve($request, 'edit');
        $row = $this->writer->container($org, $request->user(), $container, $request->all());

        return redirect()->to(ContainerLink::href($row, absolute: true, query: ['section' => 'layout']));
    }
}
