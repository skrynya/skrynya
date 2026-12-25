import { ref, watch } from 'vue';
import type { CatalogContext, CatalogRow } from '@/types/catalog';

export function useCatalogDialog(props: CatalogContext) {
    const row = ref<CatalogRow | null>(null);
    const open = ref(false);
    const removing = ref(false);
    watch(
        () => [props.organization.id, props.kind],
        () => {
            open.value = false;
            row.value = null;
        },
    );
    function show(next: CatalogRow | null, remove = false) {
        row.value = next;
        removing.value = remove;
        open.value = true;
    }
    return { row, open, removing, show };
}
