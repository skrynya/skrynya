import { ref, watch, type Ref } from 'vue';
import { choices } from '@/routes/equipments/shelves';
import type { ShelfRoute } from '@/types/shelves';
import type { MultiSelectOption } from '@/components/forms/useSchemaMultiSelect';

export function useShelfChoices(
    props: { target: ShelfRoute; kind: 'item' | 'container' },
    open: Ref<boolean>,
) {
    const search = ref('');
    const options = ref<MultiSelectOption[]>([]);
    const selected = ref<MultiSelectOption | null>(null);
    const loading = ref(false);
    const failed = ref(false);
    watch(
        [open, () => props.target, () => props.kind],
        () => {
            search.value = '';
            selected.value = null;
        },
        { immediate: true },
    );
    watch(
        [open, search, () => props.target, () => props.kind],
        ([visible, query, target, kind], _, onCleanup) => {
            options.value = [];
            failed.value = false;
            loading.value = visible;
            if (!visible) return;
            const controller = new AbortController();
            const timer = setTimeout(
                async () => {
                    try {
                        const url = new URL(
                            choices.url(target),
                            window.location.origin,
                        );
                        url.searchParams.set('kind', kind);
                        url.searchParams.set('search', query.trim());
                        const response = await fetch(url, {
                            headers: { Accept: 'application/json' },
                            signal: controller.signal,
                        });
                        if (!response.ok)
                            throw new Error('Choices unavailable');
                        const body = (await response.json()) as {
                            data: Omit<MultiSelectOption, 'selected'>[];
                        };
                        if (!controller.signal.aborted)
                            options.value = body.data.map((row) => ({
                                ...row,
                                selected: false,
                            }));
                    } catch {
                        if (!controller.signal.aborted) failed.value = true;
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
    function choose(value: string | number) {
        selected.value =
            options.value.find(
                (option) => option.value === value && !option.disabled,
            ) ?? null;
    }
    return { search, options, selected, loading, failed, choose };
}
