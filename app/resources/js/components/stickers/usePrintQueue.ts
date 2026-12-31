import { computed, reactive, toValue, type MaybeRefOrGetter } from 'vue';
import { usePage } from '@inertiajs/vue3';
import {
    stickerKey,
    stickerTypes,
    type StickerIdentity,
} from '@/types/stickers';

export const queueLimit = 40;
const queues = reactive<Record<string, StickerIdentity[]>>({});
function validEntry(value: unknown): value is StickerIdentity {
    if (!value || typeof value !== 'object') return false;
    const item = value as StickerIdentity;
    return (
        stickerTypes.includes(item.type) &&
        Number.isSafeInteger(item.id) &&
        item.id > 0
    );
}
export function normalizeQueue(value: unknown): StickerIdentity[] {
    if (!Array.isArray(value)) return [];
    const seen = new Set<string>();
    return value
        .filter(validEntry)
        .filter((entry) => {
            const key = stickerKey(entry);
            if (seen.has(key)) return false;
            seen.add(key);
            return true;
        })
        .slice(0, queueLimit)
        .map(({ type, id }) => ({ type, id }));
}
export function usePrintQueue(
    organization: MaybeRefOrGetter<number | null | undefined>,
) {
    const page = usePage();
    const key = computed(() => {
        const org = toValue(organization),
            user = page.props.auth?.user?.id;
        return org && user ? `skrynya.print.v2.${user}.${org}` : null;
    });
    function load(): StickerIdentity[] {
        const storageKey = key.value;
        if (!storageKey || typeof window === 'undefined') return [];
        if (!(storageKey in queues)) {
            try {
                queues[storageKey] = normalizeQueue(
                    JSON.parse(localStorage.getItem(storageKey) ?? '[]'),
                );
            } catch {
                queues[storageKey] = [];
            }
        }
        return queues[storageKey];
    }
    const records = computed(load);
    function save(next: StickerIdentity[]) {
        const storageKey = key.value;
        if (!storageKey || typeof window === 'undefined') return;
        queues[storageKey] = normalizeQueue(next);
        try {
            localStorage.setItem(
                storageKey,
                JSON.stringify(queues[storageKey]),
            );
        } catch {
            /* storage may be disabled */
        }
    }
    function has(record: StickerIdentity) {
        return records.value.some(
            (entry) => stickerKey(entry) === stickerKey(record),
        );
    }
    function add(record: StickerIdentity) {
        if (!has(record) && records.value.length < queueLimit)
            save([...records.value, record]);
    }
    function remove(record: StickerIdentity) {
        save(
            records.value.filter(
                (entry) => stickerKey(entry) !== stickerKey(record),
            ),
        );
    }
    function toggle(record: StickerIdentity) {
        if (has(record)) remove(record);
        else add(record);
    }
    return {
        records,
        count: computed(() => records.value.length),
        has,
        add,
        remove,
        toggle,
        clear: () => save([]),
    };
}
