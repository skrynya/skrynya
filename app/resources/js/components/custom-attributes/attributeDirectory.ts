import { reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { index } from '@/routes/custom-attributes';
import { __ } from '@/composables/useTranslation';
import type { EntityDirectoryConfig } from '@/types/entity-pages';
import type { FilterValue } from '@/types/directory-filters';
import type {
    AttributeDirectoryProps,
    AttributeFilters,
    CustomAttributeRow,
} from '@/types/custom-attributes';

const sorts = ['order', 'name-asc', 'name-desc', 'newest', 'oldest'];
export function attributeDirectoryConfig(
    props: AttributeDirectoryProps,
    filters: AttributeFilters,
): EntityDirectoryConfig {
    return {
        title: __('custom_attribute.title'),
        description:
            __('custom_attribute.subtitle') + ' · ' + props.organization.name,
        create: {
            label: __('custom_attribute.create_title'),
            enabled: props.canCreate,
        },
        empty: {
            title: __('custom_attribute.empty'),
            description: __('custom_attribute.empty_description'),
            icon: 'sliders-horizontal',
        },
        grid: 'cards',
        filter: {
            title: __('location.filters'),
            description: __('common_ui.filter_description'),
            resetLabel: __('location.clear_filters'),
            groups: props.filterGroups,
            values: filters,
            activeCount: Object.entries(filters).filter(
                ([key, value]) =>
                    !['search', 'sort'].includes(key) && Boolean(value),
            ).length,
        },
        sort: {
            label: __('location.sort_label'),
            value: filters.sort,
            options: sorts.map((value) => ({
                value,
                label: __('custom_attribute.sorts.' + value),
            })),
        },
    };
}
export function useAttributeDirectory(props: AttributeDirectoryProps) {
    const filters = reactive({ ...props.filters });
    const row = ref<CustomAttributeRow | null>(null);
    const open = ref(false);
    const removing = ref(false);
    watch(
        () => props.filters,
        (next) => Object.assign(filters, next),
    );
    watch(
        () => props.organization.id,
        () => {
            open.value = false;
            row.value = null;
        },
    );
    function search() {
        const query = Object.fromEntries(
            Object.entries(filters)
                .filter(
                    ([, value]) =>
                        value != null && value !== false && value !== '',
                )
                .map(([key, value]) => [key, value === true ? 1 : value]),
        );
        router.get(index.url(), query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }
    function filter(key: string, value: FilterValue) {
        if (!Object.hasOwn(filters, key)) return;
        filters[key] = value;
        search();
    }
    function sort(value: string) {
        if (!sorts.includes(value)) return;
        filters.sort = value;
        search();
    }
    function reset() {
        for (const key of Object.keys(filters)) {
            if (key === 'search') filters.search = '';
            else if (key === 'sort') filters.sort = 'order';
            else
                filters[key] = typeof filters[key] === 'boolean' ? false : null;
        }
        search();
    }
    function show(next: CustomAttributeRow | null, remove = false) {
        row.value = next;
        removing.value = remove;
        open.value = true;
    }
    return { filters, row, open, removing, search, filter, sort, reset, show };
}
