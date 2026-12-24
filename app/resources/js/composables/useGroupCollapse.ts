import { reactive } from 'vue';

export function useGroupCollapse() {
    const collapsed = reactive(new Set<string>());

    function isOpen(key: string): boolean {
        return !collapsed.has(key);
    }

    function setOpen(key: string, open: boolean) {
        if (open) collapsed.delete(key);
        else collapsed.add(key);
    }

    function setAll(keys: string[], open: boolean) {
        keys.forEach((key) => setOpen(key, open));
    }

    function reset() {
        collapsed.clear();
    }

    return { isOpen, setOpen, setAll, reset };
}
