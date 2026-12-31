<?php

namespace App\Services\Directories;

use Closure;
use Illuminate\Http\Request;

/** Configures presentation; sources must be authorized and scoped by the domain reader. */
final class EntitySectionDirectory
{
    /**
     * @param  array<string, EntitySectionSource>  $sources
     * @param  array<string, bool>  $capabilities
     * @param  Closure(string): string  $href
     * @param  array<array-key,mixed>  $customSections
     * @return array<array-key,mixed>
     */
    public function read(Request $request, string $entity, array $sources, array $capabilities, Closure $href, bool $allPages = false, array $customSections = []): array
    {
        $configured = config('entity_sections.'.$entity, []);
        $allowed = array_intersect_key($configured, $sources + array_fill_keys($customSections, null));
        $requested = $request->validate(['section' => ['nullable', 'string', 'max:80']])['section'] ?? null;
        if ($requested !== null) {
            abort_unless(array_key_exists($requested, $configured), 404);
            abort_unless(array_key_exists($requested, $allowed), 403);
        }
        $active = $requested ?? array_key_first($allowed);
        $navigation = [];
        $pages = [];
        foreach ($allowed as $key => $definition) {
            $source = $sources[$key] ?? null;
            $count = null;
            if ($source !== null) {
                $query = ($source->query)();
                if ($allPages || $key === $active) {
                    $page = $query->paginate(12, ['*'], $key.'_page')->withQueryString()->appends('section', $key)->through($source->present);
                    $pages[$key] = $page;
                    $count = $page->total();
                } else {
                    $count = $query->count();
                }
            }
            $action = $definition['action'] ?? null;
            if ($action !== null && ($capabilities[$action['capability']] ?? false)) {
                $action = ['key' => $action['key'], 'label' => __($action['label']), 'icon' => $action['icon']];
            } else {
                $action = null;
            }
            $navigation[] = [
                'key' => $key, 'label' => __($definition['label']), 'icon' => $definition['icon'],
                'emptyLabel' => __($definition['empty']), 'count' => $count, 'href' => $href($key), 'action' => $action,
            ];
        }

        return ['sectionNavigation' => $navigation, 'activeSection' => $active, 'sections' => (object) $pages];
    }
}
