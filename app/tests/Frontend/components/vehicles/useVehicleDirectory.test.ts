import { effectScope, nextTick, reactive } from 'vue';
import { expect, it, vi } from 'vite-plus/test';
import { useVehicleDirectory } from '@/components/vehicles/useVehicleDirectory';
import type { VehiclesIndex } from '@/types/vehicles';

const { get } = vi.hoisted(() => ({ get: vi.fn() }));
vi.mock('@inertiajs/vue3', () => ({ router: { get } }));
vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));

const navigation = { preserveState: true, preserveScroll: true, replace: true };
it('keeps transport filter types, resets all filters and follows the current workspace', async () => {
    get.mockClear();
    const scope = effectScope();
    const props = reactive<
        Pick<
            VehiclesIndex,
            'organization' | 'canCreate' | 'filters' | 'sorts' | 'filterGroups'
        >
    >({
        organization: { id: 7, name: 'First' },
        canCreate: true,
        filters: {
            search: 'car',
            sort: 'name-asc',
            brand_id: 4,
            owner_person_id: null,
            room_id: null,
        },
        sorts: ['newest', 'oldest', 'name-asc', 'name-desc'],
        filterGroups: [],
    });
    const directory = scope.run(() => useVehicleDirectory(props))!;
    expect(directory.config.value.filter?.activeCount).toBe(1);
    directory.filter('owner_person_id', '4');
    directory.filter('invalid', 1);
    directory.sort('quantity-asc');
    expect(get).not.toHaveBeenCalled();
    directory.filter('owner_person_id', 9);
    expect(directory.config.value.filter?.activeCount).toBe(2);
    expect(get).toHaveBeenLastCalledWith(
        '/vehicles/7',
        { search: 'car', sort: 'name-asc', brand_id: 4, owner_person_id: 9 },
        navigation,
    );
    directory.sort('name-desc');
    directory.reset();
    expect(get).toHaveBeenLastCalledWith(
        '/vehicles/7',
        { sort: 'newest' },
        navigation,
    );
    props.organization = { id: 8, name: 'Second' };
    props.filters = {
        search: '',
        sort: 'oldest',
        brand_id: null,
        owner_person_id: null,
        room_id: 12,
    };
    props.sorts = ['newest', 'oldest'];
    props.canCreate = false;
    await nextTick();
    expect(directory.filters).toEqual(props.filters);
    expect(
        directory.config.value.sort?.options.map((option) => option.value),
    ).toEqual(props.sorts);
    expect(directory.config.value.create?.enabled).toBe(false);
    directory.search();
    expect(get).toHaveBeenLastCalledWith(
        '/vehicles/8',
        { sort: 'oldest', room_id: 12 },
        navigation,
    );
    scope.stop();
});
