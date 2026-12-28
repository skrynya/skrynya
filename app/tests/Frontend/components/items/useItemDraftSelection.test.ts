import { effectScope, reactive } from 'vue';
import { expect, it, vi } from 'vite-plus/test';
import { useItemDraftSelection } from '@/components/items/useItemDraftSelection';

const { post, remove } = vi.hoisted(() => ({ post: vi.fn(), remove: vi.fn() }));
vi.mock('@inertiajs/vue3', () => ({ router: { post, delete: remove } }));

it('keeps selection authoritative across pages and protects against concurrent draft mutations', () => {
    post.mockClear();
    remove.mockClear();
    const props = reactive({
        organization: { id: 1, name: 'Org' },
        canPrepareContainer: true,
        containerDraftIds: [2, 99],
        records: { data: [{ id: 1 }, { id: 2 }] },
    });
    const scope = effectScope();
    const selection = scope.run(() => useItemDraftSelection(props))!;
    expect(selection.pageIds.value).toEqual([1, 2]);
    expect(selection.selectedIds.value).toEqual([2, 99]);
    expect(selection.reviewHref.value).toBe('/containers/1/draft');
    expect(selection.isSelected(2)).toBe(true);
    selection.toggle(1);
    expect(post).toHaveBeenCalledWith(
        '/containers/1/draft/select',
        { item_ids: [1], selected: true },
        expect.objectContaining({ preserveScroll: true, preserveState: true }),
    );
    expect(selection.busy.value).toBe(true);
    selection.toggle(2);
    selection.clear();
    expect(post).toHaveBeenCalledTimes(1);
    expect(remove).not.toHaveBeenCalled();
    const options = post.mock.calls[0]![2];
    options.onError({ item_ids: 'Invalid selection' });
    expect(selection.error.value).toBe('Invalid selection');
    options.onFinish();
    expect(selection.busy.value).toBe(false);
    expect(selection.selectedIds.value).toEqual([2, 99]);
    props.containerDraftIds = [1, 2, 99];
    props.records = { data: [{ id: 1 }] };
    expect(selection.pageIds.value).toEqual([1]);
    expect(selection.isSelected(99)).toBe(true);
    selection.toggle(1);
    expect(post.mock.calls[1]?.[1]).toEqual({ item_ids: [1], selected: false });
    post.mock.calls[1]![2].onFinish();
    selection.clear();
    expect(remove).toHaveBeenCalledWith(
        '/containers/1/draft',
        expect.objectContaining({ preserveState: true }),
    );
    scope.stop();
});

it('discards stale request state after organization switches and avoids unauthorized requests', () => {
    post.mockClear();
    remove.mockClear();
    const props = reactive({
        organization: { id: 1, name: 'First' },
        canPrepareContainer: true,
        containerDraftIds: [2],
        records: { data: [{ id: 2 }] },
    });
    const scope = effectScope();
    const selection = scope.run(() => useItemDraftSelection(props))!;
    selection.toggle(2);
    const stale = post.mock.calls[0]![2];
    props.organization = { id: 3, name: 'Second' };
    props.containerDraftIds = [];
    expect(selection.busy.value).toBe(false);
    expect(selection.reviewHref.value).toBe('/containers/3/draft');
    selection.selectMany({ item_ids: [2], selected: true });
    expect(post.mock.calls[1]?.[0]).toBe('/containers/3/draft/select');
    stale.onError({ message: 'Outdated' });
    stale.onFinish();
    expect(selection.error.value).toBe('');
    expect(selection.busy.value).toBe(true);
    post.mock.calls[1]![2].onFinish();
    props.canPrepareContainer = false;
    selection.toggle(2);
    selection.clear();
    expect(post).toHaveBeenCalledTimes(2);
    expect(remove).not.toHaveBeenCalled();
    scope.stop();
});
