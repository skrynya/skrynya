import { ref, type Ref } from 'vue';
import { index } from '@/routes/search';
import type { SearchGroup } from './useGlobalSearch';

const PAGE_SIZE = 24;

export function useSearchGroupPages(
    groups: Ref<SearchGroup[]>,
    query: Ref<string>,
    active: Ref<number>,
) {
    const pages = ref<Record<string, number>>({});
    const loadingGroups = ref<Record<string, boolean>>({});
    const groupErrors = ref<Record<string, boolean>>({});
    const exhausted = ref<Record<string, boolean>>({});
    const requests = new Map<string, AbortController>();

    function reset() {
        requests.forEach((controller) => controller.abort());
        requests.clear();
        pages.value = {};
        loadingGroups.value = {};
        groupErrors.value = {};
        exhausted.value = {};
    }

    function hasMore(group: SearchGroup) {
        return (
            group.results.length < group.total && !exhausted.value[group.key]
        );
    }

    async function loadMore(group: SearchGroup) {
        if (!hasMore(group) || loadingGroups.value[group.key]) return;
        const key = group.key;
        const page = (pages.value[key] ?? 0) + 1;
        const controller = new AbortController();
        requests.set(key, controller);
        loadingGroups.value[key] = true;
        groupErrors.value[key] = false;
        try {
            const response = await fetch(
                index.url({
                    query: {
                        q: query.value.trim(),
                        type: key,
                        page,
                        per_page: PAGE_SIZE,
                    },
                }),
                {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                },
            );
            if (!response.ok) throw new Error('Search failed');
            const data = (await response.json()) as {
                groups: SearchGroup[];
                pagination: { last_page: number };
            };
            if (controller.signal.aborted) return;
            const current = groups.value.find((entry) => entry.key === key);
            if (!current) return;
            const batch = data.groups.find((entry) => entry.key === key);
            if (!batch) {
                groups.value = groups.value.filter(
                    (entry) => entry.key !== key,
                );
                active.value = 0;
                return;
            }
            const previousLength = current.results.length;
            const existing = page === 1 ? [] : current.results;
            const seen = new Set(existing.map((row) => row.id));
            current.results = [
                ...existing,
                ...batch.results.filter((row) => !seen.has(row.id)),
            ];
            current.total = batch.total;
            pages.value[key] = page;
            exhausted.value[key] = page >= data.pagination.last_page;
            const start = groups.value
                .slice(0, groups.value.indexOf(current))
                .reduce((count, entry) => count + entry.results.length, 0);
            active.value = Math.max(
                0,
                start + Math.min(previousLength, current.results.length - 1),
            );
        } catch {
            if (!controller.signal.aborted) groupErrors.value[key] = true;
        } finally {
            if (requests.get(key) === controller) {
                requests.delete(key);
                loadingGroups.value[key] = false;
            }
        }
    }

    return { pages, loadingGroups, groupErrors, hasMore, loadMore, reset };
}
