<?php

namespace App\Onboarding;

final class CategoryPresetOrder
{
    /** @return list<array<string, mixed>>|null Null means a missing parent or cycle. */
    public static function sort(array $records): ?array
    {
        $pending = array_column($records, null, 'name');
        $ordered = [];
        while ($pending !== []) {
            $ready = false;
            foreach ($pending as $name => $record) {
                $parent = $record['parent_name'] ?? null;
                if ($parent !== null && ! isset($ordered[$parent])) {
                    continue;
                }
                $ordered[$name] = $record;
                unset($pending[$name]);
                $ready = true;
            }
            if (! $ready) {
                return null;
            }
        }

        return array_values($ordered);
    }
}
