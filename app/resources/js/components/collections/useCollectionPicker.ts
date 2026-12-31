import { ref, watch, type Ref } from 'vue';
import { choices } from '@/routes/item-collections';
import type { CollectionItem } from '@/types/collections';

export function useCollectionPicker(
    open: Ref<boolean>,
    identity: () => { organization: number; collection: number },
) {
    const query = ref('');
    const page = ref(1);
    const lastPage = ref(1);
    const rows = ref<CollectionItem[]>([]);
    const selected = ref<CollectionItem[]>([]);
    const busy = ref(false);
    const failed = ref(false);
    const reload = ref(0);
    watch(
        [open, () => identity().organization, () => identity().collection],
        () => {
            selected.value = [];
            query.value = '';
            page.value = 1;
        },
    );
    watch(query, () => {
        page.value = 1;
    });
    watch(
        [
            open,
            query,
            page,
            reload,
            () => identity().organization,
            () => identity().collection,
        ],
        ([visible], _, onCleanup) => {
            rows.value = [];
            failed.value = false;
            lastPage.value = 1;
            busy.value = visible;
            if (!visible) return;
            const controller = new AbortController();
            const timer = setTimeout(async () => {
                try {
                    const response = await fetch(
                        choices.url(identity(), {
                            query: {
                                search: query.value.trim(),
                                page: page.value,
                                per_page: 24,
                            },
                        }),
                        {
                            headers: { Accept: 'application/json' },
                            signal: controller.signal,
                        },
                    );
                    if (!response.ok) throw new Error('Could not load items');
                    const result = (await response.json()) as {
                        data: CollectionItem[];
                        pagination: { last_page: number };
                    };
                    if (controller.signal.aborted) return;
                    rows.value = result.data;
                    lastPage.value = result.pagination.last_page;
                } catch {
                    if (!controller.signal.aborted) failed.value = true;
                } finally {
                    if (!controller.signal.aborted) busy.value = false;
                }
            }, 200);
            onCleanup(() => {
                clearTimeout(timer);
                controller.abort();
            });
        },
        { immediate: true },
    );
    function toggle(row: CollectionItem) {
        if (selected.value.some(({ id }) => id === row.id))
            selected.value = selected.value.filter(({ id }) => id !== row.id);
        else if (selected.value.length < 100)
            selected.value = [...selected.value, row];
    }
    return {
        query,
        page,
        lastPage,
        rows,
        selected,
        busy,
        failed,
        toggle,
        retry: () => reload.value++,
    };
}
