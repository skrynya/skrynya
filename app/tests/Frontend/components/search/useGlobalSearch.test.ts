import { afterEach, expect, it, vi } from 'vitest';
import { effectScope, nextTick, ref } from 'vue';
import {
    useGlobalSearch,
    type SearchGroup,
} from '@/components/search/useGlobalSearch';

afterEach(() => {
    vi.useRealTimers();
    vi.unstubAllGlobals();
});

it('debounces the input, cancels outdated organization searches and navigates grouped results', async () => {
    vi.useFakeTimers();
    const scope = effectScope();
    const open = ref(true);
    const organization = ref<number | null>(1);
    const search = scope.run(() => useGlobalSearch(open, organization))!;
    const groups: SearchGroup[] = [
        {
            key: 'items',
            label: 'Items',
            icon: 'box',
            total: 12,
            results: [1, 2].map((id) => ({
                id,
                name: 'Item ' + id,
                subtitle: null,
                icon: 'box',
                image: null,
                href: '/items/' + id,
            })),
        },
    ];
    const fetch = vi
        .fn()
        .mockResolvedValue({ ok: true, json: async () => ({ groups }) });
    vi.stubGlobal('fetch', fetch);
    search.query.value = 'a';
    await nextTick();
    await vi.advanceTimersByTimeAsync(300);
    expect(fetch).not.toHaveBeenCalled();
    search.query.value = 'apple';
    await nextTick();
    expect(search.loading.value).toBe(true);
    await vi.advanceTimersByTimeAsync(250);
    expect(search.results.value).toHaveLength(2);
    expect(search.total.value).toBe(12);
    search.move(-1);
    expect(search.active.value).toBe(1);
    expect(
        search.position(
            search.groups.value[0],
            search.groups.value[0].results[1],
        ),
    ).toBe(1);
    organization.value = 2;
    await nextTick();
    expect(search.results.value).toEqual([]);
    expect(search.total.value).toBe(0);
    const originalSignal = fetch.mock.calls[0][1].signal as AbortSignal;
    expect(originalSignal.aborted).toBe(true);
    open.value = false;
    await nextTick();
    await vi.advanceTimersByTimeAsync(300);
    expect(fetch).toHaveBeenCalledTimes(1);
    scope.stop();
});

it('shows completed recent queries on reopening and not intermediate keystrokes', async () => {
    vi.useFakeTimers();
    const storage = new Map<string, string>();
    vi.stubGlobal('localStorage', {
        getItem: (key: string) => storage.get(key) ?? null,
        setItem: (key: string, value: string) => storage.set(key, value),
        removeItem: (key: string) => storage.delete(key),
    });
    const fetch = vi
        .fn()
        .mockResolvedValue({ ok: true, json: async () => ({ groups: [] }) });
    vi.stubGlobal('fetch', fetch);
    const scope = effectScope();
    const open = ref(true);
    const organization = ref(1);
    const user = ref(2);
    const search = scope.run(() => useGlobalSearch(open, organization, user))!;
    search.query.value = 'Pla';
    await nextTick();
    await vi.advanceTimersByTimeAsync(250);
    search.query.value = 'Play';
    await nextTick();
    await vi.advanceTimersByTimeAsync(250);
    open.value = false;
    await nextTick();
    expect(search.query.value).toBe('');
    expect(search.recent.value).toEqual(['Play']);
    open.value = true;
    await nextTick();
    expect(search.recentVisible.value).toBe(true);
    search.selectRecent('Play');
    await nextTick();
    await vi.advanceTimersByTimeAsync(250);
    expect(fetch.mock.calls[2][0]).toContain('q=Play');
    search.query.value = '';
    await nextTick();
    expect(search.recent.value).toEqual(['Play']);
    search.clearRecent();
    expect(search.recent.value).toEqual([]);
    scope.stop();
});
