import type { EntityDirectoryConfig } from '@/types/entity-pages';
import type { OrganizationDirectoryProps } from '@/types/organizations';

export function organizationDirectoryConfig(
    { copy, canCreate }: Pick<OrganizationDirectoryProps, 'copy' | 'canCreate'>,
    busy: boolean,
): EntityDirectoryConfig {
    return {
        title: copy.title,
        description: copy.description,
        create: { label: copy.add, enabled: canCreate, size: 'lg' },
        empty: { title: copy.empty, icon: 'building-2' },
        grid: 'cards',
        search: {
            label: copy.search,
            resetLabel: copy.reset,
            resultLabel: copy.title,
            busy,
        },
        pagination: {
            previous: copy.previous,
            next: copy.next,
            pageLabel: copy.page,
        },
    };
}
