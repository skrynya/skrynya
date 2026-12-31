<?php

namespace App\Http\Responses;

use App\Http\Requests\Search\GlobalSearchRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

final class GlobalSearchResponse
{
    /** @param list<array<string,mixed>> $groups */
    public static function make(GlobalSearchRequest $request, array $groups, bool $api = false): JsonResponse
    {
        $total = array_sum(array_column($groups, 'total'));
        $data = [$api ? 'data' : 'groups' => $groups, 'total' => $total];
        if ($request->entityType() !== null) {
            $page = new LengthAwarePaginator($groups[0]['results'] ?? [], $total, $request->perPage(), $request->page(), [
                'path' => $request->url(),
            ]);
            $data['pagination'] = ApiPagination::format($page->withQueryString())['pagination'];
        }

        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }
}
