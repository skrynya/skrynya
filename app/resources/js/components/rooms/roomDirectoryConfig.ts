import { ROOM_ICON } from './roomIcon';
import { __ } from '@/composables/useTranslation';
import type { EntityDirectoryConfig } from '@/types/entity-pages';
import type { RoomDirectoryProps, RoomFilters, RoomSort } from '@/types/rooms';

export const ROOM_FLAGS = [
    'is_default',
    'has_equipments',
    'has_containers',
    'has_items',
    'has_vehicles',
] as const;
export const ROOM_SORTS: {
    value: RoomSort;
    capability?: 'canViewEquipments' | 'canViewContainers' | 'canViewItems';
}[] = [
    { value: 'number-asc' },
    { value: 'number-desc' },
    { value: 'name-asc' },
    { value: 'name-desc' },
    { value: 'newest' },
    { value: 'oldest' },
    { value: 'equipments-count', capability: 'canViewEquipments' },
    { value: 'containers-count', capability: 'canViewContainers' },
    { value: 'items-count', capability: 'canViewItems' },
];

export function roomDirectoryConfig(
    props: Pick<
        RoomDirectoryProps,
        | 'organization'
        | 'canCreate'
        | 'canViewEquipments'
        | 'canViewContainers'
        | 'canViewItems'
        | 'floorOptions'
        | 'filterGroups'
    >,
    filters: RoomFilters,
    translate = __,
): EntityDirectoryConfig {
    const canFilterLocations = props.filterGroups.some(
        ({ key }) => key === 'location_id',
    );
    const activeCount = [
        ...ROOM_FLAGS.map((key) => filters[key]),
        canFilterLocations && filters.location_id !== null,
        filters.floor_id !== null,
        filters.status !== null,
    ].filter(Boolean).length;
    return {
        title: translate('room.title'),
        description:
            translate('room.subtitle') + ' · ' + props.organization.name,
        create: {
            label: translate('room.create_title'),
            enabled:
                props.canCreate &&
                props.floorOptions.some(
                    (floor) =>
                        filters.location_id === null ||
                        floor.locationId === filters.location_id,
                ),
        },
        empty: {
            title: translate('room.empty'),
            description: translate('room.empty_description'),
            icon: ROOM_ICON,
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
            options: ROOM_SORTS.filter(
                (option) => !option.capability || props[option.capability],
            ).map(({ value }) => ({
                value,
                label: translate('room.' + value),
            })),
        },
    };
}
