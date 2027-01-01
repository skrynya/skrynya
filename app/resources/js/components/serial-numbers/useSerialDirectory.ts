import { computed } from 'vue';
import { __ } from '@/composables/useTranslation';
import { useDirectoryQuery } from '@/components/directory/useDirectoryQuery';
import { organization } from '@/routes/serial-numbers';
import type { SerialIndex } from '@/types/serial-numbers';
import type { FilterValue } from '@/types/directory-filters';
import type { EntityDirectoryConfig } from '@/types/entity-pages';

export function useSerialDirectory(props: SerialIndex) {
    const { filters, search } = useDirectoryQuery(props, (id) =>
        organization.url(id),
    );
    const config = computed<EntityDirectoryConfig>(() => ({
        title: __('serial_number.title'),
        description:
            __('serial_number.subtitle') + ' · ' + props.organization.name,
        create: { label: __('serial_number.create'), enabled: props.canCreate },
        empty: { title: __('serial_number.empty'), icon: 'hash' },
        grid: 'cards',
        filter: {
            title: __('location.filters'),
            description: __('common_ui.filter_description'),
            resetLabel: __('location.clear_filters'),
            groups: props.filterGroups,
            values: filters,
            activeCount: Object.entries(filters).filter(
                ([key, value]) =>
                    !['search', 'sort'].includes(key) && value != null,
            ).length,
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
        if (!Object.hasOwn(filters, key)) return;
        filters[key] = value;
        search();
    }
    function sort(value: string) {
        if (!props.sorts.includes(value)) return;
        filters.sort = value;
        search();
    }
    function reset() {
        for (const key of Object.keys(filters)) {
            if (key === 'search') filters.search = '';
            else if (key === 'sort') filters.sort = 'newest';
            else filters[key] = null;
        }
        search();
    }
    return { config, filters, search, filter, sort, reset };
}
