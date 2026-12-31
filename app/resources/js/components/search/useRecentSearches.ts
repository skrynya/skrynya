import { computed, ref, watch, type Ref } from 'vue';

const MAX_RECENT = 10;

function normalize(value: unknown): string[] {
    if (!Array.isArray(value)) return [];
    const seen = new Set<string>();
    const terms: string[] = [];
    for (const raw of value) {
        if (typeof raw !== 'string') continue;
        const term = raw.trim();
        const key = term.toLocaleLowerCase();
        if (term.length < 2 || term.length > 100 || seen.has(key)) continue;
        seen.add(key);
        terms.push(term);
        if (terms.length === MAX_RECENT) break;
    }
    return terms;
}

export function useRecentSearches(
    user: Ref<number | null | undefined>,
    organization: Ref<number | null | undefined>,
) {
    const key = computed(() =>
        user.value == null
            ? null
            : `skrynya:search-history:v1:${user.value}:${organization.value ?? 'global'}`,
    );
    const recent = ref<string[]>([]);

    watch(
        key,
        (current) => {
            recent.value = [];
            if (!current) return;
            try {
                recent.value = normalize(
                    JSON.parse(localStorage.getItem(current) ?? '[]'),
                );
            } catch {
                // Storage may be disabled or unavailable during SSR.
            }
        },
        { immediate: true, flush: 'sync' },
    );

    function persist() {
        if (!key.value) return;
        try {
            if (recent.value.length)
                localStorage.setItem(key.value, JSON.stringify(recent.value));
            else localStorage.removeItem(key.value);
        } catch {
            // Retain the history in memory when browser storage is unavailable.
        }
    }

    function remember(term: string) {
        if (!key.value || term.trim().length < 2 || term.trim().length > 100)
            return;
        recent.value = normalize([term, ...recent.value]);
        persist();
    }

    function clear() {
        recent.value = [];
        persist();
    }

    return { key, recent, remember, clear };
}
