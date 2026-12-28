import { __ } from '@/composables/useTranslation';
import { organization } from '@/routes/items';
import { useFilteredCardDirectory } from '@/components/directory/useFilteredCardDirectory';
import type { ItemDirectoryProps } from '@/types/items';

export function useItemDirectory(
    props: Pick<
        ItemDirectoryProps,
        'organization' | 'canCreate' | 'filters' | 'sorts' | 'filterGroups'
    >,
) {
    return useFilteredCardDirectory(props, {
        entity: 'item',
        icon: 'package',
        href: (id) => organization.url(id),
        sortLabel: (value) => __('item.sorts.' + value),
    });
}
