import { __ } from '@/composables/useTranslation';
import type { EntityDirectoryConfig } from '@/types/entity-pages';
import type { FloorDirectoryProps, FloorFilters } from '@/types/floors';

export const FLOOR_SORTS = [
    { value: 'number-asc', icon: 'arrow-up', displayKey: 'floor.sort_number' },
    {
        value: 'number-desc',
        icon: 'arrow-down',
        displayKey: 'floor.sort_number',
    },
    { value: 'newest' },
    { value: 'oldest' },
] as const satisfies readonly {
    value: FloorFilters['sort'];
    icon?: string;
    displayKey?: string;
}[];

export function floorDirectoryConfig(
    props: Pick<
        FloorDirectoryProps,
        'organization' | 'locationOptions' | 'canCreate' | 'filterGroups'
    >,
    filters: FloorFilters,
    translate = __,
): EntityDirectoryConfig {
    const canFilterLocations = props.filterGroups.some(
        ({ key }) => key === 'location_id',
    );
    const activeCount = [
        filters.has_rooms,
        filters.has_equipments,
        filters.has_containers,
        canFilterLocations && filters.location_id !== null,
    ].filter(Boolean).length;

    return {
        title: translate('floor.title'),
        description:
            translate('floor.subtitle') + ' · ' + props.organization.name,
        create: {
            label: translate('floor.create_title'),
            enabled: props.canCreate && props.locationOptions.length > 0,
        },
        empty: {
            title: translate('floor.empty'),
            description: translate('floor.empty_description'),
            icon: 'layers',
        },
        filter: {
            title: translate('location.filters'),
            description: translate('common_ui.filter_description'),
            resetLabel: translate('location.clear_filters'),
            groups: props.filterGroups,
            values: filters,
            activeCount,
        },
        sort: {
            label: translate('location.sort_label'),
            value: filters.sort,
            options: FLOOR_SORTS.map((option) => ({
                value: option.value,
                label: translate('floor.' + option.value),
                ...('displayKey' in option
                    ? {
                          displayLabel: translate(option.displayKey),
                          icon: option.icon,
                      }
                    : {}),
            })),
        },
    };
}
