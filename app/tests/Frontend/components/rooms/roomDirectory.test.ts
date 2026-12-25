import { describe, expect, it, vi } from 'vite-plus/test';
import { roomDirectoryConfig } from '@/components/rooms/roomDirectoryConfig';
import { roomFilterQuery } from '@/components/rooms/useRoomDirectory';
import type { RoomFilters } from '@/types/rooms';

vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));

const filters: RoomFilters = {
    search: '  office  ',
    location_id: 1,
    floor_id: 2,
    status: 'active',
    sort: 'number-asc',
    is_default: true,
    has_equipments: false,
    has_containers: false,
    has_items: false,
    has_vehicles: false,
};
const props = {
    organization: { id: 1, name: 'Warehouse' },
    canCreate: true,
    canViewEquipments: false,
    canViewContainers: true,
    canViewItems: false,
    floorOptions: [
        {
            id: 2,
            locationId: 1,
            name: 'Ground',
            label: 'Main · Ground',
            image: null,
        },
    ],
    filterGroups: [
        {
            key: 'floor_id',
            label: 'Floor',
            kind: 'choice',
            icon: 'layers',
            options: [],
        },
    ],
} satisfies Parameters<typeof roomDirectoryConfig>[0];

describe('room directory', () => {
    it('preserves the active location context, room filters and sort in requests', () => {
        expect(roomFilterQuery(filters)).toMatchObject({
            search: 'office',
            location_id: 1,
            floor_id: 2,
            status: 'active',
            is_default: 1,
            has_items: undefined,
            sort: 'number-asc',
        });
    });

    it('does not count a workspace-fixed location and hides unauthorized sorts', () => {
        const config = roomDirectoryConfig(props, filters);
        expect(config.filter?.activeCount).toBe(3);
        expect(config.create?.enabled).toBe(true);
        const sorts = config.sort?.options.map(({ value }) => value);
        expect(sorts).toContain('containers-count');
        expect(sorts).not.toContain('items-count');
        expect(sorts).not.toContain('equipments-count');
    });

    it('does not offer creation when the selected location has no floors', () => {
        const config = roomDirectoryConfig(props, {
            ...filters,
            location_id: 99,
            floor_id: null,
        });
        expect(config.create?.enabled).toBe(false);
    });
});
