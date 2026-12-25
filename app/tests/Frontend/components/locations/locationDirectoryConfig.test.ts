import { describe, expect, it, vi } from 'vite-plus/test';
import { effectScope, reactive } from 'vue';
import { locationDirectoryConfig } from '@/components/locations/locationDirectoryConfig';
import { useLocationDirectory } from '@/components/locations/useLocationDirectory';
import type {
    LocationDirectoryProps,
    LocationFilters,
} from '@/types/locations';

const get = vi.hoisted(() => vi.fn());
vi.mock('@inertiajs/vue3', () => ({ router: { get } }));
const filters: LocationFilters = {
    search: '',
    type: 'internal',
    status: 'active',
    has_floors: true,
    has_rooms: false,
    sort: 'newest',
};
const props: Pick<
    LocationDirectoryProps,
    | 'organization'
    | 'canCreate'
    | 'filterGroups'
    | 'canViewFloors'
    | 'canViewRooms'
> = {
    organization: { id: 1, name: 'Organization' },
    canCreate: true,
    filterGroups: [],
    canViewFloors: true,
    canViewRooms: false,
};
const translate = (key: string) => key;

describe('location directory configuration', () => {
    it('preserves allowed actions, active filter count, and permission-scoped sorting options', () => {
        const config = locationDirectoryConfig(props, filters, translate);
        expect(config.create).toMatchObject({
            enabled: true,
            showInEmpty: true,
        });
        expect(config.filter?.activeCount).toBe(3);
        expect(config.sort?.options.map((option) => option.value)).toEqual([
            'newest',
            'oldest',
            'name-asc',
            'name-desc',
            'code-asc',
            'code-desc',
            'floors-count',
        ]);
        expect(
            locationDirectoryConfig(
                { ...props, canCreate: false },
                filters,
                translate,
            ).create?.enabled,
        ).toBe(false);
        expect(
            locationDirectoryConfig(
                { ...props, canViewFloors: false, canViewRooms: true },
                filters,
                translate,
            ).sort?.options.map((option) => option.value),
        ).toContain('rooms-count');
    });

    it('rejects unavailable sorts even when capabilities change and preserves other filters', () => {
        get.mockClear();
        const scope = effectScope();
        const context = reactive({ ...props, filters });
        const directory = scope.run(() => useLocationDirectory(context))!;
        try {
            directory.sortBy('rooms-count');
            directory.sortBy('invalid');
            expect(get).not.toHaveBeenCalled();
            directory.sortBy('floors-count');
            expect(directory.filters.sort).toBe('floors-count');
            expect(get).toHaveBeenCalledOnce();
            expect(get.mock.calls[0]?.[1]).toMatchObject({
                sort: 'floors-count',
                type: 'internal',
                status: 'active',
                has_floors: 1,
            });
            context.canViewFloors = false;
            directory.sortBy('floors-count');
            expect(get).toHaveBeenCalledOnce();
        } finally {
            scope.stop();
        }
    });
});
