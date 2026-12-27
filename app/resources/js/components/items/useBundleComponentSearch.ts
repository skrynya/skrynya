import { ref, watch, toValue, type MaybeRefOrGetter } from 'vue';
import { bundleChoices } from '@/routes/items';
import type { BundleMode } from '@/types/items';

type BundleChoice = { id: number; label: string };
type RouteArgs = { organization: number; item: number };

export function useBundleComponentSearch(
    open: MaybeRefOrGetter<boolean>,
    routeArgs: MaybeRefOrGetter<RouteArgs>,
    mode: MaybeRefOrGetter<BundleMode>,
) {
    const search = ref('');
    const available = ref<BundleChoice[]>([]);
    const loading = ref(false);
    const searchError = ref(false);

    watch(
        [
            () => toValue(open),
            search,
            () => toValue(mode),
            () => toValue(routeArgs),
        ],
        ([visible, query, selectedMode, args], _, onCleanup) => {
            available.value = [];
            searchError.value = false;
            loading.value = visible;
            if (!visible) return;

            const controller = new AbortController();
            const timer = setTimeout(
                async () => {
                    try {
                        const url = new URL(
                            bundleChoices.url(args),
                            window.location.origin,
                        );
                        if (query.trim())
                            url.searchParams.set('search', query.trim());
                        url.searchParams.set('mode', selectedMode);
                        const response = await fetch(url, {
                            headers: { Accept: 'application/json' },
                            signal: controller.signal,
                        });
                        if (!response.ok) throw new Error('Picker unavailable');
                        const body = (await response.json()) as {
                            data: BundleChoice[];
                        };
                        if (!controller.signal.aborted)
                            available.value = body.data;
                    } catch {
                        if (!controller.signal.aborted)
                            searchError.value = true;
                    } finally {
                        if (!controller.signal.aborted) loading.value = false;
                    }
                },
                query.trim() ? 200 : 0,
            );
            onCleanup(() => {
                clearTimeout(timer);
                controller.abort();
            });
        },
        { immediate: true },
    );

    return { search, available, loading, searchError };
}
