import { computed } from 'vue';
import { useDirectoryQuery } from '@/components/directory/useDirectoryQuery';
import { __ } from '@/composables/useTranslation';
import { organization } from '@/routes/item-collections';
import type { CollectionsIndex } from '@/types/collections';
import type { FilterValue } from '@/types/directory-filters';
import type { EntityDirectoryConfig } from '@/types/entity-pages';

type Context = Pick<
    CollectionsIndex,
    'organization' | 'canCreate' | 'filters' | 'sorts' | 'filterGroups'
>;

export function useCollectionDirectory(props: Context) {
    const { filters, search } = useDirectoryQuery(
        props,
        (id) => organization.url(id),
        (_, value) => value !== false,
    );
    const config = computed<EntityDirectoryConfig>(() => ({
        title: __('collection.title'),
        description:
            __('collection.subtitle') + ' · ' + props.organization.name,
        create: { label: __('collection.create'), enabled: props.canCreate },
        empty: {
            title: __('collection.empty'),
            description: __('collection.empty_description'),
            icon: 'disc',
        },
        grid: 'cards',
        filter: {
            title: __('location.filters'),
            description: __('common_ui.filter_description'),
            resetLabel: __('location.clear_filters'),
            groups: props.filterGroups,
            values: filters,
            activeCount:
                Number(filters.status !== null) + Number(filters.has_items),
        },
        sort: {
            label: __('location.sort_label'),
            value: filters.sort,
            options: props.sorts.map((value) => ({
                value,
                label: __('location.sort.' + value),
            })),
        },
    }));

    function filter(key: string, value: FilterValue) {
        if (key === 'has_items') filters.has_items = value === true;
        else if (key === 'status')
            filters.status = typeof value === 'string' ? value : null;
        else return;
        search();
    }

    function reset() {
        Object.assign(filters, { status: null, has_items: false });
        search();
    }

    function sort(value: string) {
        if (!props.sorts.includes(value)) return;
        filters.sort = value;
        search();
    }

    return { config, filters, search, filter, reset, sort };
}
