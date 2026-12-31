import { computed } from 'vue';
import { useDirectoryQuery } from '@/components/directory/useDirectoryQuery';
import { __ } from '@/composables/useTranslation';
import { organization } from '@/routes/vehicles';
import type { EntityDirectoryConfig } from '@/types/entity-pages';
import type { FilterValue } from '@/types/directory-filters';
import type { VehiclesIndex } from '@/types/vehicles';

type Context = Pick<
    VehiclesIndex,
    'organization' | 'canCreate' | 'filters' | 'sorts' | 'filterGroups'
>;

export function useVehicleDirectory(props: Context) {
    const { filters, search } = useDirectoryQuery(props, (id) =>
        organization.url(id),
    );
    const config = computed<EntityDirectoryConfig>(() => ({
        title: __('vehicle.title'),
        description: __('vehicle.subtitle') + ' · ' + props.organization.name,
        grid: 'cards',
        create: { label: __('vehicle.create'), enabled: props.canCreate },
        empty: {
            title: __('vehicle.empty'),
            description: __('vehicle.empty_description'),
            icon: 'car',
        },
        sort: {
            label: __('location.sort_label'),
            value: filters.sort,
            options: props.sorts.map((value) => ({
                value,
                label: __('location.sort.' + value),
            })),
        },
        filter: {
            title: __('location.filters'),
            description: __('common_ui.filter_description'),
            resetLabel: __('location.clear_filters'),
            groups: props.filterGroups,
            values: filters,
            activeCount: [
                filters.brand_id,
                filters.room_id,
                filters.owner_person_id,
            ].filter((id) => id !== null).length,
        },
    }));

    function filter(key: string, value: FilterValue) {
        if (
            (key === 'brand_id' ||
                key === 'room_id' ||
                key === 'owner_person_id') &&
            (typeof value === 'number' || value === null)
        ) {
            filters[key] = value;
            search();
        }
    }
    function sort(value: string) {
        if (!props.sorts.includes(value)) return;
        filters.sort = value;
        search();
    }
    function reset() {
        Object.assign(filters, {
            sort: 'newest',
            search: '',
            brand_id: null,
            room_id: null,
            owner_person_id: null,
        });
        search();
    }

    return { config, filters, search, filter, sort, reset };
}
