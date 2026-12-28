import { computed, reactive, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { __ } from '@/composables/useTranslation';
import type { EntityDirectoryConfig } from '@/types/entity-pages';
import type {
    FilterValue,
    DirectoryFilterGroup,
} from '@/types/directory-filters';

type DirectoryContext = {
    organization: { id: number; name: string };
    canCreate: boolean;
    filters: Record<string, FilterValue> & { search: string; sort: string };
    sorts: string[];
    filterGroups: DirectoryFilterGroup[];
};

type DirectoryOptions = {
    entity: string;
    icon: string;
    href: (organizationId: number) => string;
    sortLabel: (value: string) => string;
};

export function useFilteredCardDirectory(
    props: DirectoryContext,
    options: DirectoryOptions,
) {
    const filters = reactive({ ...props.filters });
    watch(
        () => props.filters,
        (next) => {
            for (const key of Object.keys(filters))
                if (!Object.hasOwn(next, key)) delete filters[key];
            Object.assign(filters, next);
        },
    );
    const config = computed<EntityDirectoryConfig>(() => ({
        title: __(options.entity + '.title'),
        description:
            __(options.entity + '.subtitle') + ' · ' + props.organization.name,
        create: {
            label: __(options.entity + '.create_title'),
            enabled: props.canCreate,
        },
        empty: { title: __(options.entity + '.empty'), icon: options.icon },
        grid: 'cards',
        filter: {
            title: __('location.filters'),
            description: __('common_ui.filter_description'),
            emptyLabel: __('common_ui.no_filter_options'),
            resetLabel: __('location.clear_filters'),
            groups: props.filterGroups,
            values: filters,
            activeCount: Object.entries(filters).filter(
                ([key, value]) =>
                    !['search', 'sort'].includes(key) &&
                    value != null &&
                    value !== '',
            ).length,
        },
        sort: {
            label: __('location.sort_label'),
            value: filters.sort,
            options: props.sorts.map((value) => ({
                value,
                label: options.sortLabel(value),
            })),
        },
    }));
    function search() {
        router.get(
            options.href(props.organization.id),
            Object.fromEntries(
                Object.entries(filters).filter(
                    ([, value]) => value != null && value !== '',
                ),
            ),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }
    function filter(key: string, value: FilterValue) {
        if (key !== 'search' && key !== 'sort' && Object.hasOwn(filters, key)) {
            filters[key] = value;
            search();
        }
    }
    function sort(value: string) {
        if (props.sorts.includes(value)) {
            filters.sort = value;
            search();
        }
    }
    function reset() {
        for (const key of Object.keys(filters))
            filters[key] =
                key === 'search' ? '' : key === 'sort' ? 'newest' : null;
        search();
    }
    return { filters, config, search, sort, filter, reset };
}
