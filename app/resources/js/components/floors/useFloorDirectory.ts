import { reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { organization } from '@/routes/floors';
import type { FloorFilters, FloorRow } from '@/types/floors';
import type { FilterValue } from '@/types/directory-filters';
import { FLOOR_SORTS } from './floorDirectoryConfig';

export function floorFilterQuery(filters: FloorFilters) {
    return {
        search: filters.search.trim() || undefined,
        location_id: filters.location_id ?? '',
        sort: filters.sort,
        has_rooms: filters.has_rooms ? 1 : undefined,
        has_equipments: filters.has_equipments ? 1 : undefined,
        has_containers: filters.has_containers ? 1 : undefined,
    };
}
export function useFloorDirectory(props: {
    filters: FloorFilters;
    organization: { id: number };
}) {
    const filters = reactive({ ...props.filters });
    const selected = ref<FloorRow | null>(null);
    const removing = ref(false);
    const open = ref(false);
    watch(
        () => props.filters,
        (value) => Object.assign(filters, value),
    );
    watch(
        () => props.organization.id,
        () => {
            open.value = false;
            selected.value = null;
        },
    );
    function search() {
        router.get(
            organization.url(props.organization.id),
            floorFilterQuery(filters),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }
    function applyFilter(key: string, value: FilterValue) {
        if (
            key === 'location_id' &&
            (value === null || typeof value === 'number')
        ) {
            filters.location_id = value;
            search();
            return;
        }
        if (
            (key === 'has_rooms' ||
                key === 'has_equipments' ||
                key === 'has_containers') &&
            typeof value === 'boolean'
        ) {
            filters[key] = value;
            search();
        }
    }
    function sortBy(value: string) {
        const option = FLOOR_SORTS.find((sort) => sort.value === value);
        if (!option) return;
        filters.sort = option.value;
        search();
    }
    function reset() {
        Object.assign(filters, {
            search: '',
            location_id: null,
            has_rooms: false,
            has_equipments: false,
            has_containers: false,
            sort: 'number-asc',
        });
        search();
    }
    function showModal(row: FloorRow | null, remove = false) {
        selected.value = row;
        removing.value = remove;
        open.value = true;
    }
    return {
        filters,
        selected,
        removing,
        open,
        search,
        applyFilter,
        sortBy,
        reset,
        showModal,
    };
}
