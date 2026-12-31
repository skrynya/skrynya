import { effectScope, nextTick, reactive } from 'vue';
import { expect, it, vi } from 'vite-plus/test';
import { useCollectionDirectory } from '@/components/collections/useCollectionDirectory';
import type { CollectionsIndex } from '@/types/collections';

const { get } = vi.hoisted(() => ({ get: vi.fn() }));
vi.mock('@inertiajs/vue3', () => ({ router: { get } }));
vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));

const navigation = { preserveState: true, preserveScroll: true, replace: true };
function context(): Pick<
    CollectionsIndex,
    'organization' | 'canCreate' | 'filters' | 'sorts' | 'filterGroups'
> {
    return {
        organization: { id: 7, name: 'First' },
        canCreate: true,
        filters: {
            search: 'games',
            sort: 'name-asc',
            status: 'active',
            has_items: false,
        },
        sorts: ['newest', 'oldest', 'name-asc', 'name-desc'],
        filterGroups: [],
    };
}

it('preserves query behavior and resets only collection filters', () => {
    get.mockClear();
    const scope = effectScope();
    const directory = scope.run(() =>
        useCollectionDirectory(reactive(context())),
    )!;
    expect(directory.config.value.filter?.activeCount).toBe(1);
    expect(directory.config.value.create?.label).toBe('collection.create');
    expect(
        directory.config.value.sort?.options.map((option) => option.value),
    ).toEqual(context().sorts);
    directory.filter('has_items', true);
    expect(directory.config.value.filter?.activeCount).toBe(2);
    expect(get).toHaveBeenLastCalledWith(
        '/item-collections/7',
        {
            search: 'games',
            sort: 'name-asc',
            status: 'active',
            has_items: true,
        },
        navigation,
    );
    directory.sort('quantity-asc');
    directory.filter('invalid', true);
    expect(get).toHaveBeenCalledTimes(1);
    directory.sort('name-desc');
    directory.reset();
    expect(directory.config.value.filter?.activeCount).toBe(0);
    expect(get).toHaveBeenLastCalledWith(
        '/item-collections/7',
        { search: 'games', sort: 'name-desc' },
        navigation,
    );
    scope.stop();
});

it('synchronizes the selected organization, available sort options and server filters', async () => {
    const scope = effectScope();
    const props = reactive(context());
    const directory = scope.run(() => useCollectionDirectory(props))!;
    props.organization = { id: 8, name: 'Second' };
    props.filters = {
        search: '',
        sort: 'newest',
        status: null,
        has_items: false,
    };
    props.sorts = ['newest'];
    props.canCreate = false;
    await nextTick();
    expect(directory.filters).toEqual(props.filters);
    expect(directory.config.value.description).toBe(
        'collection.subtitle · Second',
    );
    expect(directory.config.value.create?.enabled).toBe(false);
    expect(directory.config.value.sort?.options).toEqual([
        { value: 'newest', label: 'location.sort.newest' },
    ]);
    directory.search();
    expect(get).toHaveBeenLastCalledWith(
        '/item-collections/8',
        { sort: 'newest' },
        navigation,
    );
    scope.stop();
});
