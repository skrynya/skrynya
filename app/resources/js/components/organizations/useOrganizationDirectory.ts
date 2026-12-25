import { computed, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { index } from '@/routes/organizations';
import { useOrganizationSwitch } from '@/composables/useOrganizationSwitch';
import type {
    OrganizationDirectoryProps,
    OrganizationRow,
} from '@/types/organizations';

export function useOrganizationDirectory(
    props: Pick<OrganizationDirectoryProps, 'filters'>,
) {
    const page = usePage();
    const search = ref(props.filters.search);
    const open = ref(false);
    const selected = ref<OrganizationRow | null>(null);
    const busy = ref(false);
    const { switching, switchTo } = useOrganizationSwitch();
    const memberIds = computed(
        () =>
            new Set(
                page.props.workspace?.organizations.map(({ id }) => id) ?? [],
            ),
    );
    const activeId = computed(
        () => page.props.workspace?.activeOrganizationId ?? null,
    );

    watch(
        () => props.filters.search,
        (value) => {
            search.value = value;
        },
    );

    function edit(organization: OrganizationRow | null) {
        selected.value = organization;
        open.value = true;
    }
    function applySearch() {
        if (busy.value) return;
        router.get(
            index.url(),
            { search: search.value || undefined },
            {
                preserveState: true,
                replace: true,
                onStart: () => {
                    busy.value = true;
                },
                onFinish: () => {
                    busy.value = false;
                },
            },
        );
    }
    function isMember(id: number) {
        return memberIds.value.has(id);
    }
    function isActive(id: number) {
        return activeId.value === id;
    }

    return {
        search,
        open,
        selected,
        busy,
        switching,
        switchTo,
        edit,
        applySearch,
        isMember,
        isActive,
    };
}
