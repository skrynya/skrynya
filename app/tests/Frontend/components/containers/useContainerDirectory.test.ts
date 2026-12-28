import { effectScope, nextTick, reactive } from 'vue';
import { expect, it, vi } from 'vite-plus/test';
import { router } from '@inertiajs/vue3';
import { useContainerDirectory } from '@/components/containers/useContainerDirectory';
import { useItemDirectory } from '@/components/items/useItemDirectory';
import { useDirectoryEditor } from '@/components/directory/useDirectoryEditor';
import { organization as containers } from '@/routes/containers';
import { organization as items } from '@/routes/items';
import type { ContainerDirectoryProps } from '@/types/containers';

vi.mock('@inertiajs/vue3', () => ({ router: { get: vi.fn() } }));
vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));

type Context = Pick<
    ContainerDirectoryProps,
    'organization' | 'canCreate' | 'filters' | 'sorts' | 'filterGroups'
>;

function context(): Context {
    return {
        organization: { id: 7, name: 'First' },
        canCreate: true,
        filters: {
            search: 'box',
            sort: 'newest',
            status: 'active',
            parent_filter: null,
        },
        sorts: ['newest', 'order'],
        filterGroups: [],
    };
}

const navigation = { preserveState: true, preserveScroll: true, replace: true };

it('applies container search, filters and sort with the existing URL and query contract', () => {
    vi.mocked(router.get).mockClear();
    const scope = effectScope();
    const props = reactive(context());
    const directory = scope.run(() => useContainerDirectory(props))!;
    expect(directory.config.value.filter?.activeCount).toBe(1);
    expect(directory.config.value.sort?.options).toEqual([
        { value: 'newest', label: 'location.sort.newest' },
        { value: 'order', label: 'container.order_sort' },
    ]);
    directory.filter('parent_filter', 'room:9');
    expect(router.get).toHaveBeenLastCalledWith(
        containers.url(7),
        {
            search: 'box',
            sort: 'newest',
            status: 'active',
            parent_filter: 'room:9',
        },
        navigation,
    );
    expect(directory.config.value.filter?.activeCount).toBe(2);
    directory.filter('unknown', 'invalid');
    directory.sort('invalid');
    expect(router.get).toHaveBeenCalledTimes(1);
    directory.sort('order');
    expect(directory.filters.sort).toBe('order');
    directory.reset();
    expect(router.get).toHaveBeenLastCalledWith(
        containers.url(7),
        { sort: 'newest' },
        navigation,
    );
    expect(directory.config.value.filter?.activeCount).toBe(0);
    scope.stop();
});

it('discards unavailable filters after an organization switch and preserves item labels and routes', async () => {
    const scope = effectScope();
    const props = reactive(context());
    const directory = scope.run(() => useContainerDirectory(props))!;
    const itemDirectory = scope.run(() => useItemDirectory(props))!;
    props.organization = { id: 8, name: 'Second' };
    props.filters = { search: '', sort: 'newest', container_type_id: 11 };
    props.canCreate = false;
    await nextTick();
    expect(directory.filters).toEqual(props.filters);
    expect(directory.config.value.description).toBe(
        'container.subtitle · Second',
    );
    expect(directory.config.value.create?.enabled).toBe(false);
    directory.search();
    expect(router.get).toHaveBeenLastCalledWith(
        containers.url(8),
        { sort: 'newest', container_type_id: 11 },
        navigation,
    );
    expect(itemDirectory.config.value.empty.icon).toBe('package');
    expect(itemDirectory.config.value.sort?.options[1].label).toBe(
        'item.sorts.order',
    );
    itemDirectory.search();
    expect(router.get).toHaveBeenLastCalledWith(
        items.url(8),
        { sort: 'newest', container_type_id: 11 },
        navigation,
    );
    scope.stop();
});

it('guards editor actions and clears the selected record immediately when switching organizations', () => {
    const scope = effectScope();
    const props = reactive({
        organization: { id: 1 },
        canCreate: false,
        canEdit: true,
        canDelete: false,
    });
    const { editor, showEditor } = scope.run(() =>
        useDirectoryEditor<{ id: number }>(props),
    )!;
    const row = { id: 10 };
    showEditor(null);
    showEditor(row, true);
    expect(editor.open).toBe(false);
    showEditor(row);
    expect(editor.row).toBe(row);
    props.organization.id = 2;
    expect(editor).toEqual({ open: false, row: null, removing: false });
    props.canDelete = true;
    showEditor(row, true);
    expect(editor.removing).toBe(true);
    scope.stop();
});
