import { computed, onScopeDispose, ref, watch, type Ref } from 'vue';
import { index } from '@/routes/search';
import { useSearchGroupPages } from './useSearchGroupPages';
import { useRecentSearches } from './useRecentSearches';

export type SearchResult = {
    id: number;
    name: string;
    subtitle: string | null;
    icon: string;
    image: string | null;
    href: string;
};

export type SearchGroup = {
    key: string;
    label: string;
    icon: string;
    total: number;
    results: SearchResult[];
};

export function useGlobalSearch(
    open: Ref<boolean>,
    organization: Ref<number | null | undefined>,
    user: Ref<number | null | undefined> = ref(undefined),
) {
    const query = ref('');
    const groups = ref<SearchGroup[]>([]);
    const loading = ref(false);
    const failed = ref(false);
    const active = ref(0);
    const groupPages = useSearchGroupPages(groups, query, active);
    const history = useRecentSearches(user, organization);
    const recentVisible = computed(
        () => query.value.trim() === '' && history.recent.value.length > 0,
    );
    let completed: { term: string; scope: string | null } | null = null;

    function rememberCompleted() {
        if (completed && completed.scope === history.key.value)
            history.remember(completed.term);
        completed = null;
    }

    function selectRecent(term: string) {
        query.value = term;
    }

    function clearRecent() {
        completed = null;
        history.clear();
        active.value = 0;
    }
    const results = computed(() =>
        groups.value.flatMap((group) => group.results),
    );
    const total = computed(() =>
        groups.value.reduce((sum, group) => sum + group.total, 0),
    );
    watch(
        [query, organization, user, open],
        (
            [value, org, account, visible],
            [previous, oldOrg, oldAccount],
            onCleanup,
        ) => {
            if (org !== oldOrg || account !== oldAccount) {
                completed = null;
                query.value = '';
                value = '';
            } else if (!visible || value.trim() === '') {
                rememberCompleted();
                if (!visible) query.value = '';
            } else if (completed && previous && value !== previous) {
                // Preserve completed, distinct searches, not each intermediate keystroke.
                const next = value.trim().toLocaleLowerCase();
                const last = completed.term.toLocaleLowerCase();
                if (!next.startsWith(last) && !last.startsWith(next))
                    rememberCompleted();
            }
            groupPages.reset();
            groups.value = [];
            active.value = 0;
            failed.value = false;
            loading.value = visible && value.trim().length >= 2;
            if (!loading.value) return;
            const controller = new AbortController();
            const timeout = setTimeout(async () => {
                try {
                    const url = index.url({ query: { q: value.trim() } });
                    const response = await fetch(url, {
                        headers: { Accept: 'application/json' },
                        signal: controller.signal,
                    });
                    if (!response.ok) throw new Error('Search failed');
                    const data = (await response.json()) as {
                        groups: SearchGroup[];
                    };
                    if (!controller.signal.aborted) {
                        groups.value = data.groups;
                        completed = {
                            term: value.trim(),
                            scope: history.key.value,
                        };
                    }
                } catch {
                    if (!controller.signal.aborted) failed.value = true;
                } finally {
                    if (!controller.signal.aborted) loading.value = false;
                }
            }, 250);
            onCleanup(() => {
                clearTimeout(timeout);
                controller.abort();
            });
        },
    );
    onScopeDispose(() => {
        rememberCompleted();
        groupPages.reset();
        groups.value = [];
    });
    function move(delta: number) {
        const length = recentVisible.value
            ? history.recent.value.length
            : results.value.length;
        if (length) active.value = (active.value + delta + length) % length;
    }
    function position(group: SearchGroup, row: SearchResult) {
        return (
            groups.value
                .slice(0, groups.value.indexOf(group))
                .reduce((count, current) => count + current.results.length, 0) +
            group.results.indexOf(row)
        );
    }
    return {
        query,
        groups,
        total,
        loading,
        failed,
        active,
        results,
        move,
        position,
        groupPages,
        recent: history.recent,
        recentVisible,
        selectRecent,
        clearRecent,
    };
}
