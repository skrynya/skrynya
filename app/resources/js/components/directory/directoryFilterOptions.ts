import type {
    DirectoryFilterGroup,
    DirectoryFilterOption,
    FilterValue,
} from '@/types/directory-filters';

export function filterOptionKey(
    group: DirectoryFilterGroup,
    option: DirectoryFilterOption,
): string {
    return group.kind === 'choice' ? group.key : option.key!;
}

export function isFilterOptionPressed(
    group: DirectoryFilterGroup,
    option: DirectoryFilterOption,
    values: Record<string, FilterValue>,
): boolean {
    const value = values[filterOptionKey(group, option)];
    return group.kind === 'choice'
        ? (value ?? null) === option.value
        : value === true;
}

/** Unknown counts remain visible. Never hide a selected option or its reset. */
export function visibleDirectoryFilterGroups(
    groups: DirectoryFilterGroup[],
    values: Record<string, FilterValue>,
): DirectoryFilterGroup[] {
    return groups.flatMap((group) => {
        const options = group.options.filter(
            (option) =>
                option.count !== 0 ||
                (group.kind === 'choice' && option.value === null) ||
                isFilterOptionPressed(group, option, values),
        );
        const meaningful = options.some(
            (option) => group.kind === 'flags' || option.value !== null,
        );
        return meaningful ? [{ ...group, options }] : [];
    });
}
