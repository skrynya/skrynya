import { describe, expect, it, vi } from 'vite-plus/test';
import { effectScope } from 'vue';
import { floorDirectoryConfig } from '@/components/floors/floorDirectoryConfig';
import { useFloorDirectory } from '@/components/floors/useFloorDirectory';
import type { FloorDirectoryProps, FloorFilters } from '@/types/floors';

const get = vi.hoisted(() => vi.fn());
vi.mock('@inertiajs/vue3', () => ({ router: { get } }));
const filters: FloorFilters = {
    search: '',
    location_id: 5,
    sort: 'number-asc',
    has_rooms: true,
    has_equipments: false,
    has_containers: false,
};
const props: Pick<
    FloorDirectoryProps,
    'organization' | 'locationOptions' | 'canCreate' | 'filterGroups'
> = {
    organization: { id: 1, name: 'Organization' },
    locationOptions: [{ id: 5, name: 'Home' }],
    canCreate: true,
    filterGroups: [
        {
            key: 'location_id',
            label: 'Location',
            icon: 'map-pin',
            kind: 'choice',
            options: [],
        },
    ],
};
const translate = (key: string) => key;

describe('floor directory configuration', () => {
    it('preserves the allowed floor creation action and counts only exposed location filters', () => {
        const config = floorDirectoryConfig(props, filters, translate);
        expect(config.create?.enabled).toBe(true);
        expect(config.filter?.activeCount).toBe(2);
        expect(
            floorDirectoryConfig(
                { ...props, filterGroups: [] },
                filters,
                translate,
            ).filter?.activeCount,
        ).toBe(1);
        expect(
            floorDirectoryConfig(
                { ...props, locationOptions: [] },
                filters,
                translate,
            ).create?.enabled,
        ).toBe(false);
        expect(
            floorDirectoryConfig(
                { ...props, canCreate: false },
                filters,
                translate,
            ).create?.enabled,
        ).toBe(false);
        expect(config.sort?.options).toEqual([
            {
                value: 'number-asc',
                label: 'floor.number-asc',
                displayLabel: 'floor.sort_number',
                icon: 'arrow-up',
            },
            {
                value: 'number-desc',
                label: 'floor.number-desc',
                displayLabel: 'floor.sort_number',
                icon: 'arrow-down',
            },
            { value: 'newest', label: 'floor.newest' },
            { value: 'oldest', label: 'floor.oldest' },
        ]);
    });

    it('accepts only configured sort values and preserves the filters in the request', () => {
        get.mockClear();
        const scope = effectScope();
        const directory = scope.run(() =>
            useFloorDirectory({ organization: props.organization, filters }),
        )!;
        try {
            directory.sortBy('invalid');
            expect(get).not.toHaveBeenCalled();
            expect(directory.filters.sort).toBe('number-asc');
            directory.sortBy('number-desc');
            expect(directory.filters.sort).toBe('number-desc');
            expect(get).toHaveBeenCalledOnce();
            expect(get.mock.calls[0]?.[1]).toMatchObject({
                sort: 'number-desc',
                location_id: 5,
                has_rooms: 1,
            });
        } finally {
            scope.stop();
        }
    });
});
