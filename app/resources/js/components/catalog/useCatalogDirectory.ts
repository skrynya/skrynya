import { computed, reactive, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { __ } from '@/composables/useTranslation';
import type { EntityDirectoryConfig } from '@/types/entity-pages';
import type { FilterValue } from '@/types/directory-filters';
import type { CatalogDirectoryProps } from '@/types/catalog';
import { catalogRoutes } from './catalogRoutes';

export function useCatalogDirectory(props: CatalogDirectoryProps) {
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
        title: __('catalog.' + props.entity + '.title'),
        description:
            __('catalog.' + props.entity + '.subtitle') +
            ' · ' +
            props.organization.name,
        create: {
            label: __('catalog.' + props.entity + '.create_title'),
            enabled: props.canCreate,
        },
        empty: {
            title: __('catalog.' + props.entity + '.empty'),
            icon: props.icon,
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
                label: __('catalog.sorts.' + value),
            })),
        },
    }));
    function search() {
        const query = Object.fromEntries(
            Object.entries(filters).filter(
                ([, value]) => value != null && value !== false && value !== '',
            ),
        );
        router.get(
            catalogRoutes(props.kind).organization.url(props.organization.id),
            query,
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }
    function filter(key: string, value: FilterValue) {
        if (!Object.hasOwn(filters, key)) return;
        filters[key] = value;
        search();
    }
    function sort(value: string) {
        if (!props.sorts.includes(value)) return;
        filters.sort = value;
        search();
    }
    function reset() {
        for (const key of Object.keys(filters)) {
            if (key === 'search') filters.search = '';
            else if (key === 'sort') filters.sort = 'name-asc';
            else filters[key] = null;
        }
        search();
    }
    return { filters, config, search, filter, sort, reset };
}
