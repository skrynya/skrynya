import { reactive, toValue, watch, type MaybeRefOrGetter } from 'vue';
import type {
    DirectoryFilterGroup,
    FilterValue,
} from '@/types/directory-filters';

export function hasActiveFilter(
    group: DirectoryFilterGroup,
    values: Record<string, FilterValue>,
): boolean {
    return group.options.some((option) =>
        group.kind === 'flags'
            ? values[option.key!] === true
            : option.value !== null &&
              option.value !== '' &&
              values[group.key] === option.value,
    );
}

export function useDirectoryFilterDisclosure(
    groups: MaybeRefOrGetter<DirectoryFilterGroup[]>,
    values: MaybeRefOrGetter<Record<string, FilterValue>>,
) {
    const opened = reactive<Record<string, boolean>>({});
    watch(
        () =>
            Object.fromEntries(
                toValue(groups).map((group) => [
                    group.key,
                    hasActiveFilter(group, toValue(values)),
                ]),
            ),
        (next, previous) => {
            for (const key of Object.keys(opened))
                if (!Object.hasOwn(next, key)) delete opened[key];
            for (const [key, active] of Object.entries(next)) {
                if (!previous || previous[key] !== active) opened[key] = active;
            }
        },
        { immediate: true, flush: 'sync' },
    );
    function toggle(key: string, value: boolean) {
        opened[key] = value;
    }
    return { opened, toggle };
}
