import { effectScope, nextTick, reactive, ref } from 'vue';
import { afterEach, beforeEach, expect, it, vi } from 'vite-plus/test';
import { useContainerDraft } from '@/components/containers/useContainerDraft';
import { draftStorageKey } from '@/components/containers/draftLineState';
import type { DraftRow } from '@/types/containers';

const { post, remove } = vi.hoisted(() => ({ post: vi.fn(), remove: vi.fn() }));
vi.mock('@inertiajs/vue3', () => ({ router: { post, delete: remove } }));

const row: DraftRow = {
    id: 12,
    name: 'Tools',
    available: '3.5000',
    fractional: true,
    serialized: false,
    tracked: false,
    eligible: true,
    choices: [],
    unit: 'm',
};
const line = (quantity: string) => ({
    12: { item_id: 12, quantity, serial_ids: [], bundle_instance_ids: [] },
});
const values = new Map<string, string>();
const key = (organization: number, user = 1) =>
    draftStorageKey(user, organization);

function context() {
    return reactive({
        organization: { id: 7 },
        draftRows: [row],
        existingContainers: [
            { value: 77, label: 'Box', disabled: false },
            { value: 88, label: 'Unavailable', disabled: true },
        ],
    });
}
beforeEach(() => {
    post.mockClear();
    remove.mockClear();
    values.clear();
    vi.stubGlobal('window', {
        sessionStorage: {
            getItem: (name: string) => values.get(name) ?? null,
            setItem: (name: string, value: string) => values.set(name, value),
            removeItem: (name: string) => values.delete(name),
        },
    });
});
afterEach(() => vi.unstubAllGlobals());

it('restores quantity drafts, reconciles server rows and never writes into another organization or user scope', async () => {
    values.set(key(7), JSON.stringify(line('2.3')));
    values.set(key(8), JSON.stringify(line('0.7')));
    values.set(key(8, 2), JSON.stringify(line('1.1')));
    const props = context();
    const user = ref(1);
    const scope = effectScope();
    const draft = scope.run(() => useContainerDraft(props, () => user.value))!;
    expect(draft.payload.value).toEqual(Object.values(line('2.3')));
    draft.lines.value[12]!.quantity = '2.5';
    expect(JSON.parse(values.get(key(7))!)).toEqual(line('2.5'));
    props.draftRows = [{ ...row, available: '1' }];
    await nextTick();
    expect(draft.valid.value).toBe(false);
    expect(draft.payload.value[0]?.quantity).toBe('2.5');

    props.organization = { id: 8 };
    props.draftRows = [row];
    await nextTick();
    expect(draft.payload.value[0]?.quantity).toBe('0.7');
    expect(JSON.parse(values.get(key(7))!)).toEqual(line('2.5'));
    user.value = 2;
    await nextTick();
    expect(draft.payload.value[0]?.quantity).toBe('1.1');
    expect(draft.valid.value).toBe(true);
    expect(JSON.parse(values.get(key(8))!)).toEqual(line('0.7'));
    scope.stop();
});

it('only attaches to available containers, prevents duplicate writes and clears the saved draft on success', () => {
    const props = context();
    const scope = effectScope();
    const draft = scope.run(() => useContainerDraft(props, () => 1))!;
    draft.showAttach();
    expect(draft.attachOpen.value).toBe(true);
    draft.attach(88);
    draft.attach(999);
    expect(post).not.toHaveBeenCalled();
    draft.attach(77);
    expect(post).toHaveBeenCalledWith(
        '/containers/7/draft/77',
        { contents: Object.values(line('1')) },
        expect.objectContaining({ preserveScroll: true }),
    );
    expect(draft.busy.value).toBe(true);
    draft.remove(12);
    draft.clear();
    expect(post).toHaveBeenCalledTimes(1);
    expect(remove).not.toHaveBeenCalled();
    const callbacks = post.mock.calls[0]![2];
    callbacks.onError({ contents: 'Out of stock' });
    expect(draft.attachError.value).toBe('Out of stock');
    callbacks.onFinish();
    expect(draft.busy.value).toBe(false);
    expect(values.has(key(7))).toBe(true);
    draft.attach(77);
    post.mock.calls[1]![2].onSuccess();
    post.mock.calls[1]![2].onFinish();
    expect(draft.attachOpen.value).toBe(false);
    expect(values.has(key(7))).toBe(false);
    scope.stop();
});

it('ignores a stale success/error callback after a workspace switch and keeps newer requests busy', async () => {
    values.set(key(8), JSON.stringify(line('2')));
    const props = context();
    const scope = effectScope();
    const draft = scope.run(() => useContainerDraft(props, () => 1))!;
    draft.showAttach();
    draft.attach(77);
    const stale = post.mock.calls[0]![2];
    props.organization = { id: 8 };
    props.draftRows = [{ ...row }];
    await nextTick();
    expect(draft.attachOpen.value).toBe(false);
    expect(draft.busy.value).toBe(false);
    expect(draft.payload.value[0]?.quantity).toBe('2');
    draft.remove(12);
    expect(post.mock.calls[1]?.[0]).toBe('/containers/8/draft/select');
    stale.onSuccess();
    stale.onError({ contents: 'Old error' });
    stale.onFinish();
    expect(draft.attachError.value).toBe('');
    expect(draft.error.value).toBe('');
    expect(draft.busy.value).toBe(true);
    expect(JSON.parse(values.get(key(8))!)).toEqual(line('2'));
    post.mock.calls[1]![2].onFinish();
    draft.clear();
    expect(remove).toHaveBeenCalledWith(
        '/containers/8/draft',
        expect.objectContaining({ preserveScroll: true }),
    );
    remove.mock.calls[0]![1].onSuccess();
    remove.mock.calls[0]![1].onFinish();
    expect(values.has(key(8))).toBe(false);
    scope.stop();
});
