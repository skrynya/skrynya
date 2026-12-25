import { __ } from '@/composables/useTranslation';
import type { EntityDirectoryConfig } from '@/types/entity-pages';
import type {
    LocationCapabilities,
    LocationDirectoryProps,
    LocationFilters,
    LocationSort,
} from '@/types/locations';

type SortCapabilities = Pick<
    LocationCapabilities,
    'canViewFloors' | 'canViewRooms'
>;

export function locationSortValues(
    capabilities: SortCapabilities,
): LocationSort[] {
    return [
        'newest',
        'oldest',
        'name-asc',
        'name-desc',
        'code-asc',
        'code-desc',
        ...(capabilities.canViewFloors ? ['floors-count' as const] : []),
        ...(capabilities.canViewRooms ? ['rooms-count' as const] : []),
    ];
}

export function locationDirectoryConfig(
    props: Pick<
        LocationDirectoryProps,
        | 'organization'
        | 'canCreate'
        | 'filterGroups'
        | 'canViewFloors'
        | 'canViewRooms'
    >,
    filters: LocationFilters,
    translate = __,
): EntityDirectoryConfig {
    const activeCount = [
        filters.type !== null,
        filters.status !== null,
        filters.has_floors,
        filters.has_rooms,
    ].filter(Boolean).length;

    return {
        title: translate('location.title'),
        description:
            translate('location.subtitle') + ' · ' + props.organization.name,
        create: {
            label: translate('location.create_title'),
            enabled: props.canCreate,
            showInEmpty: true,
        },
        empty: {
            title: translate('location.empty'),
            description: translate('location.empty_description'),
            icon: 'map-pin',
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
            options: locationSortValues(props).map((value) => ({
                value,
                label: translate('location.sort.' + value),
            })),
        },
    };
}
