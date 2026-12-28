import { ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { draftAttach, draftClear, draftSelect } from '@/routes/containers';
import type { DraftRow } from '@/types/containers';
import type { SchemaField } from '@/types/form-schema';
import { useContainerDraftLines } from './useContainerDraftLines';

type DraftContext = {
    organization: { id: number };
    draftRows: DraftRow[];
    existingContainers: SchemaField['options'];
};

export function useContainerDraft(props: DraftContext, userId: () => number) {
    const draft = useContainerDraftLines(props, userId);
    const open = ref(false);
    const attachOpen = ref(false);
    const busy = ref(false);
    const error = ref('');
    const attachError = ref('');
    let revision = 0;

    watch(
        draft.storageKey,
        () => {
            revision++;
            open.value = false;
            attachOpen.value = false;
            busy.value = false;
            error.value = '';
            attachError.value = '';
        },
        { flush: 'sync' },
    );

    function begin(kind: 'selection' | 'attach', onSuccess?: () => void) {
        if (busy.value) return null;
        const request = ++revision;
        busy.value = true;
        const errors = kind === 'attach' ? attachError : error;
        errors.value = '';
        return {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                if (request === revision) onSuccess?.();
            },
            onFinish: () => {
                if (request === revision) busy.value = false;
            },
            onError: (values: Record<string, string>) => {
                if (request === revision)
                    errors.value = Object.values(values).join(' ');
            },
        };
    }

    function showCreate() {
        if (!busy.value && draft.valid.value) open.value = true;
    }

    function showAttach() {
        if (
            !busy.value &&
            draft.valid.value &&
            props.existingContainers.length
        ) {
            attachError.value = '';
            attachOpen.value = true;
        }
    }

    function attach(container: number) {
        if (
            !draft.valid.value ||
            !props.existingContainers.some(
                (option) =>
                    Number(option.value) === container && !option.disabled,
            )
        )
            return;
        const options = begin('attach', () => {
            draft.clearSaved();
            attachOpen.value = false;
        });
        if (options)
            router.post(
                draftAttach.url({
                    organization: props.organization.id,
                    container,
                }),
                { contents: draft.payload.value },
                options,
            );
    }

    function remove(id: number) {
        if (!props.draftRows.some((row) => row.id === id)) return;
        const options = begin('selection');
        if (options)
            router.post(
                draftSelect.url(props.organization.id),
                { item_id: id, selected: false },
                options,
            );
    }

    function clear() {
        if (!props.draftRows.length) return;
        const options = begin('selection', draft.clearSaved);
        if (options)
            router.delete(draftClear.url(props.organization.id), options);
    }

    return {
        ...draft,
        open,
        attachOpen,
        busy,
        error,
        attachError,
        showCreate,
        showAttach,
        attach,
        remove,
        clear,
    };
}
