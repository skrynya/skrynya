import { afterEach, expect, it, vi } from 'vite-plus/test';
import { ref } from 'vue';
import { useSearchGroupPages } from '@/components/search/useSearchGroupPages';
import type { SearchGroup } from '@/components/search/useGlobalSearch';

const rows = (start: number, end: number) =>
    Array.from({ length: end - start + 1 }, (_, i) => ({
        id: start + i,
        name: 'Item',
        subtitle: null,
        image: null,
        icon: 'box',
        href: '/items/' + (start + i),
    }));
const group = (total: number, start: number, end: number): SearchGroup => ({
    key: 'items',
    label: 'Items',
    icon: 'box',
    total,
    results: rows(start, end),
});
const response = (batch: SearchGroup, lastPage: number) => ({
    ok: true,
    json: async () => ({
        groups: [batch],
        pagination: { last_page: lastPage },
    }),
});

afterEach(() => vi.unstubAllGlobals());

it('opens the entire first page and loads subsequent pages without duplicate preview rows', async () => {
    const groups = ref([group(30, 1, 6)]);
    const query = ref('play');
    const active = ref(0);
    const state = useSearchGroupPages(groups, query, active);
    const fetch = vi
        .fn()
        .mockResolvedValueOnce(response(group(30, 1, 24), 2))
        .mockResolvedValueOnce(response(group(30, 25, 30), 2));
    vi.stubGlobal('fetch', fetch);
    await state.loadMore(groups.value[0]);
    expect(groups.value[0].results).toHaveLength(24);
    expect(fetch.mock.calls[0][0]).toContain('type=items');
    expect(fetch.mock.calls[0][0]).toContain('page=1');
    expect(state.hasMore(groups.value[0])).toBe(true);
    await state.loadMore(groups.value[0]);
    expect(fetch.mock.calls[1][0]).toContain('page=2');
    expect(groups.value[0].results.map((row) => row.id)).toEqual(
        rows(1, 30).map((row) => row.id),
    );
    expect(state.hasMore(groups.value[0])).toBe(false);
});

it('aborts expanded requests when the search context changes', async () => {
    const groups = ref([group(30, 1, 6)]);
    const state = useSearchGroupPages(groups, ref('play'), ref(0));
    let resolve!: (value: ReturnType<typeof response>) => void;
    const fetch = vi.fn().mockReturnValue(
        new Promise((r) => {
            resolve = r;
        }),
    );
    vi.stubGlobal('fetch', fetch);
    const pending = state.loadMore(groups.value[0]);
    state.reset();
    resolve(response(group(30, 1, 24), 2));
    await pending;
    expect(fetch.mock.calls[0][1].signal.aborted).toBe(true);
    expect(groups.value[0].results).toHaveLength(6);
});
