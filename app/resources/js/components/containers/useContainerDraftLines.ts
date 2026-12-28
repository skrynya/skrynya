import { computed, ref, watch } from 'vue';
import type { DraftLine, DraftRow } from '@/types/containers';
import { draftStorageKey, reconcileDraft, validDraft } from './draftLineState';

type DraftContext = { organization: { id: number }; draftRows: DraftRow[] };

function readSaved(key: string): unknown {
    if (typeof window === 'undefined') return {};
    try {
        return JSON.parse(window.sessionStorage.getItem(key) ?? '{}');
    } catch {
        return {};
    }
}

function clearSaved(key: string): void {
    if (typeof window === 'undefined') return;
    try {
        window.sessionStorage.removeItem(key);
    } catch {
        /* storage can be disabled */
    }
}

function writeSaved(key: string, lines: Record<number, DraftLine>): void {
    if (typeof window === 'undefined') return;
    if (Object.keys(lines).length === 0) {
        clearSaved(key);
        return;
    }
    try {
        window.sessionStorage.setItem(key, JSON.stringify(lines));
    } catch {
        /* storage can be disabled */
    }
}

/** Only the server's current draft rows and available identities are retained. */
export function useContainerDraftLines(
    props: DraftContext,
    userId: () => number,
) {
    const storageKey = computed(() =>
        draftStorageKey(userId(), props.organization.id),
    );
    const activeKey = ref(storageKey.value);
    const lines = ref<Record<number, DraftLine>>({});
    watch(
        () => [storageKey.value, props.draftRows] as const,
        ([key, rows], old) => {
            const previous = old?.[0] === key ? lines.value : readSaved(key);
            activeKey.value = key;
            lines.value = reconcileDraft(rows, previous);
        },
        { immediate: true },
    );
    watch(lines, (value) => writeSaved(activeKey.value, value), {
        deep: true,
        flush: 'sync',
        immediate: true,
    });

    const payload = computed(() =>
        props.draftRows.map((row) => lines.value[row.id]!).filter(Boolean),
    );
    const valid = computed(
        () =>
            activeKey.value === storageKey.value &&
            validDraft(props.draftRows, lines.value),
    );

    return {
        storageKey,
        lines,
        payload,
        valid,
        clearSaved: () => clearSaved(storageKey.value),
    };
}
