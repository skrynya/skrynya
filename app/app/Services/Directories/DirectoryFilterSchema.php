<?php

namespace App\Services\Directories;

use LogicException;

/** Builds localized UI metadata. Query validation and authorization stay in the domain service. */
final class DirectoryFilterSchema
{
    /**
     * @param  array<string, bool>  $capabilities
     * @param  array<string, int|null>  $counts
     * @param  array<string, list<array<string, mixed>>>  $dynamicOptions
     * @return list<array<string, mixed>>
     */
    public function build(string $directory, array $capabilities, array $counts, array $dynamicOptions = []): array
    {
        $groups = [];
        foreach (config('directory_filters.'.$directory, []) as $key => $group) {
            if (isset($group['capability']) && ($capabilities[$group['capability']] ?? false) !== true) {
                continue;
            }
            if (! in_array($group['kind'], ['choice', 'flags'], true)) {
                throw new LogicException('Unsupported directory filter kind.');
            }
            $options = [];
            foreach ([...$group['options'], ...($dynamicOptions[$group['optionSource'] ?? ''] ?? [])] as $option) {
                if (isset($option['capability']) && ($capabilities[$option['capability']] ?? false) !== true) {
                    continue;
                }
                if ($group['kind'] === 'flags' && ! isset($option['key'])) {
                    throw new LogicException('A flag filter must define a key.');
                }
                $options[] = [
                    ...(isset($option['key']) ? ['key' => $option['key']] : []),
                    'value' => $option['value'],
                    'label' => $option['labelText'] ?? __($option['label']),
                    'icon' => $option['icon'],
                    ...(isset($option['image']) ? ['image' => $option['image']] : []),
                    ...(isset($option['color']) ? ['color' => $option['color']] : []),
                    ...(isset($option['flag']) ? ['flag' => $option['flag']] : []),
                    'count' => isset($option['count']) ? ($counts[$option['count']] ?? null) : null,
                ];
            }
            if ($options !== []) {
                $groups[] = [
                    'key' => $key, 'label' => __($group['label']), 'icon' => $group['icon'],
                    'kind' => $group['kind'], 'options' => $options,
                ];
            }
        }

        return $groups;
    }
}
