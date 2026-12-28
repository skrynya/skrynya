import { __ } from '@/composables/useTranslation';
import { organization } from '@/routes/containers';
import { useFilteredCardDirectory } from '@/components/directory/useFilteredCardDirectory';
import type { ContainerDirectoryProps } from '@/types/containers';

export function useContainerDirectory(
    props: Pick<
        ContainerDirectoryProps,
        'organization' | 'canCreate' | 'filters' | 'sorts' | 'filterGroups'
    >,
) {
    return useFilteredCardDirectory(props, {
        entity: 'container',
        icon: 'box',
        href: (id) => organization.url(id),
        sortLabel: (value) =>
            value === 'order'
                ? __('container.order_sort')
                : __('location.sort.' + value),
    });
}
