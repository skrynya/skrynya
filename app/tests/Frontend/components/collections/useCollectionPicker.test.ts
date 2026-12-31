import { afterEach, expect, it, vi } from 'vitest';
import { effectScope, nextTick, ref } from 'vue';
import { useCollectionPicker } from '@/components/collections/useCollectionPicker';

afterEach(() => {
    vi.useRealTimers();
    vi.unstubAllGlobals();
});

it('preserves selected items while searching and paging, and isolates collection contexts', async () => {
    vi.useFakeTimers();
    const scope = effectScope();
    const open = ref(true);
    const collection = ref(2);
    const fetch = vi.fn().mockImplementation(async (url: string) => {
        const id =
            new URL(url, 'http://localhost').searchParams.get('page') === '2'
                ? 2
                : 1;
        return {
            ok: true,
            json: async () => ({
                data: [
                    {
                        id,
                        name: 'Item ' + id,
                        icon: 'package',
                        image: null,
                        href: '/items/' + id,
                    },
                ],
                pagination: { last_page: 2 },
            }),
        };
    });
    vi.stubGlobal('fetch', fetch);
    const picker = scope.run(() =>
        useCollectionPicker(open, () => ({
            organization: 1,
            collection: collection.value,
        })),
    )!;
    await vi.advanceTimersByTimeAsync(250);
    picker.toggle(picker.rows.value[0]);
    picker.page.value = 2;
    await nextTick();
    await vi.advanceTimersByTimeAsync(250);
    picker.toggle(picker.rows.value[0]);
    expect(picker.selected.value.map((row) => row.id)).toEqual([1, 2]);
    picker.query.value = 'book';
    await nextTick();
    await vi.advanceTimersByTimeAsync(250);
    expect(picker.page.value).toBe(1);
    expect(picker.selected.value).toHaveLength(2);
    collection.value = 3;
    await nextTick();
    expect(picker.selected.value).toEqual([]);
    expect(picker.rows.value).toEqual([]);
    expect(fetch.mock.calls[2][1].signal.aborted).toBe(true);
    open.value = false;
    await nextTick();
    await vi.advanceTimersByTimeAsync(250);
    expect(fetch).toHaveBeenCalledTimes(3);
    scope.stop();
});
