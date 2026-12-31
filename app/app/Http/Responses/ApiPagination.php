<?php

namespace App\Http\Responses;

use Illuminate\Pagination\LengthAwarePaginator;

/** Keep API pagination metadata separate without changing Inertia paginator props. */
final class ApiPagination
{
    public const int DEFAULT_SIZE = 24;

    public static function perPage(): int
    {
        $data = request()->validate([
            'page' => ['nullable', 'integer', 'between:1,1000000'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ]);

        return (int) ($data['per_page'] ?? self::DEFAULT_SIZE);
    }

    /**
     * @param  LengthAwarePaginator<covariant array-key, covariant mixed>  $page
     * @return array<array-key,mixed>
     */
    public static function format(LengthAwarePaginator $page): array
    {
        return ['data' => $page->items(), 'pagination' => [
            'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(),
            'total' => $page->total(), 'from' => $page->firstItem(), 'to' => $page->lastItem(),
            'next_page_url' => $page->nextPageUrl(), 'prev_page_url' => $page->previousPageUrl(),
        ]];
    }
}
