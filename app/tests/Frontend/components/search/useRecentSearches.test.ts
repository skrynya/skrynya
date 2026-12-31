import { afterEach, expect, it, vi } from 'vite-plus/test';
import { effectScope, ref } from 'vue';
import { useRecentSearches } from '@/components/search/useRecentSearches';

afterEach(() => vi.unstubAllGlobals());

it('deduplicates, caps and isolates browser history by user and organization', () => {
    const storage = new Map<string, string>();
    vi.stubGlobal('localStorage', {
        getItem: (key: string) => storage.get(key) ?? null,
        setItem: (key: string, value: string) => storage.set(key, value),
        removeItem: (key: string) => storage.delete(key),
    });
    const user = ref<number | null>(1);
    const organization = ref<number | null>(11);
    const scope = effectScope();
    const history = scope.run(() => useRecentSearches(user, organization))!;
    history.remember('PlayStation');
    history.remember('  apple  ');
    history.remember('PLAYSTATION');
    expect(history.recent.value).toEqual(['PLAYSTATION', 'apple']);
    organization.value = 22;
    expect(history.recent.value).toEqual([]);
    history.remember('Nintendo');
    user.value = 2;
    expect(history.recent.value).toEqual([]);
    user.value = 1;
    expect(history.recent.value).toEqual(['Nintendo']);
    organization.value = 11;
    expect(history.recent.value).toEqual(['PLAYSTATION', 'apple']);
    for (let i = 0; i < 15; i++) history.remember('Term ' + i);
    expect(history.recent.value).toHaveLength(10);
    expect(history.recent.value[0]).toBe('Term 14');
    history.clear();
    expect(history.recent.value).toEqual([]);
    organization.value = 22;
    expect(history.recent.value).toEqual(['Nintendo']);
    scope.stop();
});

it('does not fail if browser storage is disabled', () => {
    vi.stubGlobal('localStorage', {
        getItem: () => {
            throw new Error('disabled');
        },
        setItem: () => {
            throw new Error('disabled');
        },
        removeItem: () => {
            throw new Error('disabled');
        },
    });
    const scope = effectScope();
    const history = scope.run(() => useRecentSearches(ref(1), ref(2)))!;
    history.remember('Apple');
    expect(history.recent.value).toEqual(['Apple']);
    history.clear();
    expect(history.recent.value).toEqual([]);
    scope.stop();
});
