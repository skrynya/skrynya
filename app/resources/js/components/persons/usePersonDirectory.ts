import { computed } from 'vue';
import { useDirectoryQuery } from '@/components/directory/useDirectoryQuery';
import { __ } from '@/composables/useTranslation';
import { organization } from '@/routes/persons';
import type { FilterValue } from '@/types/directory-filters';
import type { PersonsIndex } from '@/types/persons';
import type { EntityDirectoryConfig } from '@/types/entity-pages';

type Context = Pick<
    PersonsIndex,
    'organization' | 'canCreate' | 'filters' | 'sorts' | 'filterGroups'
>;

export function usePersonDirectory(props: Context) {
    const { filters, search } = useDirectoryQuery(
        props,
        (id) => organization.url(id),
        (_, value) => value !== false,
    );
    const config = computed<EntityDirectoryConfig>(() => ({
        title: __('person.title'),
        description: __('person.subtitle') + ' · ' + props.organization.name,
        create: { label: __('person.create'), enabled: props.canCreate },
        empty: { title: __('person.empty'), icon: 'user-round' },
        grid: 'cards',
        filter: {
            title: __('location.filters'),
            description: __('common_ui.filter_description'),
            resetLabel: __('location.clear_filters'),
            groups: props.filterGroups,
            values: filters,
            activeCount:
                Number(filters.has_items) + Number(filters.has_vehicles),
        },
        sort: {
            label: __('location.sort_label'),
            value: filters.sort,
            options: props.sorts.map((value) => ({
                value,
                label: __('catalog.sorts.' + value),
            })),
        },
    }));

    function filter(key: string, value: FilterValue) {
        if (key !== 'has_items' && key !== 'has_vehicles') return;
        filters[key] = value === true;
        search();
    }
    function reset() {
        Object.assign(filters, { has_items: false, has_vehicles: false });
        search();
    }
    function sort(value: string) {
        if (!props.sorts.includes(value)) return;
        filters.sort = value;
        search();
    }

    return { config, filters, search, filter, reset, sort };
}
