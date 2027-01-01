<?php

namespace App\Services\Changelog;

use App\Http\Responses\ApiPagination;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\Changelog\Configuration;
use Skrynya\Laravel\Changelog\Services\ChangelogReader;
use Throwable;

final readonly class ChangelogHistory
{
    public function __construct(private ChangelogReader $reader) {}

    /** @return array<string,mixed> */
    public function read(Request $request, bool $api = false): array
    {
        $categories = Configuration::categories();
        $input = $request->validate([
            'category' => ['sometimes', 'required', Rule::in(['all', ...$categories])],
            'locale' => ['sometimes', 'required', Rule::in(Configuration::locales())],
            'page' => ['nullable', 'integer', 'between:1,1000000'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ]);
        $category = $input['category'] ?? 'all';
        // The web page follows the selected UI language; API clients may request another locale.
        $locale = $this->reader->locale($api ? ($input['locale'] ?? null) : null);
        $size = (int) ($input['per_page'] ?? 10);
        $page = (int) ($input['page'] ?? 1);
        $configured = config('changelog.current_version');
        $version = null;
        $state = 'development';
        $releases = new LengthAwarePaginator([], 0, $size, $page, ['path' => LengthAwarePaginator::resolveCurrentPath()]);
        if ($configured !== null && $configured !== '') {
            try {
                $version = Configuration::currentVersion();
                $releases = $this->reader->paginate($category, $locale, $size, $page);
                $state = 'ready';
            } catch (Throwable $error) {
                Log::warning('Unable to load release history.', ['exception_class' => $error::class]);
                abort_if($api, 503);
                $state = 'unavailable';
            }
        }

        if ($api) {
            return ['current_version' => $version, 'locale' => $locale, 'category' => $category, ...ApiPagination::format($releases)];
        }

        return ['currentVersion' => $version, 'locale' => $locale, 'activeCategory' => $category, 'categories' => $categories, 'state' => $state, 'releases' => $releases];
    }
}
