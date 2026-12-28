import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { draft, draftSelect, draftClear } from '@/routes/containers';
import type { ItemDirectoryProps, ItemRow } from '@/types/items';

type SelectionContext = Pick<
    ItemDirectoryProps,
    'organization' | 'canPrepareContainer' | 'containerDraftIds'
> & { records: { data: Pick<ItemRow, 'id'>[] } };

type SelectionChange = { item_ids: number[]; selected: boolean };

/** Persistent container selection; the server remains authoritative across pages and filters. */
export function useItemDraftSelection(props: SelectionContext) {
    const busy = ref(false);
    const error = ref('');
    const pageIds = computed(() => props.records.data.map((item) => item.id));
    const selectedIds = computed(() => props.containerDraftIds ?? []);
    const selected = computed(() => new Set(selectedIds.value));
    const reviewHref = computed(() => draft.url(props.organization.id));
    let revision = 0;

    watch(
        () => props.organization.id,
        () => {
            revision++;
            busy.value = false;
            error.value = '';
        },
        { flush: 'sync' },
    );

    function begin() {
        if (!props.canPrepareContainer || busy.value) return null;
        const request = ++revision;
        busy.value = true;
        error.value = '';
        return {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => {
                if (request === revision) busy.value = false;
            },
            onError: (errors: Record<string, string>) => {
                if (request === revision)
                    error.value = Object.values(errors).join(' ');
            },
        };
    }

    function isSelected(itemId: number) {
        return selected.value.has(itemId);
    }

    function selectMany(change: SelectionChange) {
        if (!change.item_ids.length) return;
        const options = begin();
        if (options)
            router.post(
                draftSelect.url(props.organization.id),
                change,
                options,
            );
    }

    function toggle(itemId: number) {
        selectMany({ item_ids: [itemId], selected: !isSelected(itemId) });
    }

    function clear() {
        const options = begin();
        if (options)
            router.delete(draftClear.url(props.organization.id), options);
    }

    return {
        busy,
        error,
        pageIds,
        selectedIds,
        reviewHref,
        isSelected,
        selectMany,
        toggle,
        clear,
    };
}
