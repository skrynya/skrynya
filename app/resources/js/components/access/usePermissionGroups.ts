import { computed, watch } from 'vue';
import { useGroupCollapse } from '@/composables/useGroupCollapse';
import { groupPermissions } from '@/lib/accessPermissions';
import type { AccessRow } from '@/types/access';

export type PermissionGroup = ReturnType<
    typeof groupPermissions<AccessRow>
>[number];

export function usePermissionGroups(props: { rows: AccessRow[] }) {
    const groups = computed(() => groupPermissions(props.rows));
    const { isOpen, setOpen, setAll, reset } = useGroupCollapse();
    const groupKeys = computed(() => groups.value.map(({ key }) => key));
    const anyOpen = computed(() => groupKeys.value.some(isOpen));

    watch(() => props.rows, reset);

    function toggleAll() {
        setAll(groupKeys.value, !anyOpen.value);
    }

    return { groups, anyOpen, isOpen, setOpen, toggleAll };
}
