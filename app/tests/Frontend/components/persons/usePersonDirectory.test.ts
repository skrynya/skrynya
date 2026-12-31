import { effectScope, nextTick, reactive } from 'vue';
import { expect, it, vi } from 'vite-plus/test';
import { usePersonDirectory } from '@/components/persons/usePersonDirectory';
import { useDirectoryEditor } from '@/components/directory/useDirectoryEditor';
import type { PersonsIndex } from '@/types/persons';

const { get } = vi.hoisted(() => ({ get: vi.fn() }));
vi.mock('@inertiajs/vue3', () => ({ router: { get } }));
vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));

type Context = Pick<
    PersonsIndex,
    | 'organization'
    | 'canCreate'
    | 'canEdit'
    | 'filters'
    | 'sorts'
    | 'filterGroups'
>;

function context(): Context {
    return {
        organization: { id: 7, name: 'First' },
        canCreate: true,
        canEdit: true,
        filters: {
            search: 'Ada',
            sort: 'name-asc',
            has_items: false,
            has_vehicles: true,
        },
        sorts: ['name-asc', 'name-desc', 'newest', 'oldest'],
        filterGroups: [],
    };
}
const navigation = { preserveState: true, preserveScroll: true, replace: true };

it('keeps people filters and labels when changing sort or clearing flags', () => {
    get.mockClear();
    const scope = effectScope();
    const directory = scope.run(() => usePersonDirectory(reactive(context())))!;
    expect(directory.config.value.filter?.activeCount).toBe(1);
    expect(directory.config.value.sort?.options[0]).toEqual({
        value: 'name-asc',
        label: 'catalog.sorts.name-asc',
    });
    directory.filter('has_items', true);
    expect(directory.config.value.filter?.activeCount).toBe(2);
    expect(get).toHaveBeenLastCalledWith(
        '/persons/7',
        {
            search: 'Ada',
            sort: 'name-asc',
            has_items: true,
            has_vehicles: true,
        },
        navigation,
    );
    directory.sort('quantity-asc');
    directory.filter('unknown', true);
    expect(get).toHaveBeenCalledTimes(1);
    directory.sort('oldest');
    directory.reset();
    expect(directory.config.value.filter?.activeCount).toBe(0);
    expect(get).toHaveBeenLastCalledWith(
        '/persons/7',
        { search: 'Ada', sort: 'oldest' },
        navigation,
    );
    scope.stop();
});

it('updates organization context and protects a directory without delete permission', async () => {
    const scope = effectScope();
    const props = reactive(context());
    const directory = scope.run(() => usePersonDirectory(props))!;
    const { editor, showEditor } = scope.run(() =>
        useDirectoryEditor<{ id: number }>(props),
    )!;
    showEditor({ id: 4 }, true);
    expect(editor.open).toBe(false);
    showEditor({ id: 4 });
    expect(editor.open).toBe(true);
    props.organization = { id: 8, name: 'Second' };
    props.filters = {
        search: '',
        sort: 'name-desc',
        has_items: false,
        has_vehicles: false,
    };
    props.canCreate = false;
    props.canEdit = false;
    await nextTick();
    expect(editor).toEqual({ open: false, row: null, removing: false });
    expect(directory.filters).toEqual(props.filters);
    expect(directory.config.value.create?.enabled).toBe(false);
    directory.search();
    expect(get).toHaveBeenLastCalledWith(
        '/persons/8',
        { sort: 'name-desc' },
        navigation,
    );
    scope.stop();
});
