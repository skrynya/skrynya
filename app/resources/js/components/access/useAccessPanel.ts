import { router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { __ } from '@/composables/useTranslation';
import type { AccessPanelProps, AccessRow } from '@/types/access';
import { resolveAccessAction } from './accessModalActions';

type PanelProps = Pick<
    AccessPanelProps,
    'kind' | 'organization' | 'rows' | 'search' | 'canCreate'
> & {
    indexUrl: string;
    tab?: string;
};

export function useAccessPanel(props: PanelProps) {
    const searchValue = ref(props.search);
    const open = ref(false);
    const selected = ref<AccessRow | null>(null);
    const removing = ref(false);
    const isPermissions = computed(() => props.kind === 'permissions');

    const title = computed(() => {
        if (props.organization && props.kind === 'users')
            return __('access.members');
        return __('access.' + props.kind);
    });
    const createLabel = computed(() => {
        const action = resolveAccessAction({
            kind: props.kind,
            organization: props.organization,
            row: null,
            removing: false,
        });
        return action ? __('access.' + action.mode) : null;
    });
    const resultCount = computed(() =>
        props.search ? props.rows.total : undefined,
    );

    watch(
        () => [props.kind, props.organization?.id, props.search],
        () => {
            searchValue.value = props.search;
            open.value = false;
        },
    );

    function showModal(row: AccessRow | null, remove = false) {
        selected.value = row;
        removing.value = remove;
        open.value = true;
    }

    function create() {
        if (props.canCreate && createLabel.value) showModal(null);
    }

    function edit(row: AccessRow) {
        showModal(row);
    }

    function remove(row: AccessRow) {
        showModal(row, true);
    }

    function search() {
        router.get(
            props.indexUrl,
            { search: searchValue.value || undefined, tab: props.tab },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    return {
        title,
        createLabel,
        isPermissions,
        resultCount,
        searchValue,
        open,
        selected,
        removing,
        create,
        edit,
        remove,
        search,
    };
}
