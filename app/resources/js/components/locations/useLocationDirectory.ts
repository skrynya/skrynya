import { reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { organization } from '@/routes/locations';
import type { FilterValue } from '@/types/directory-filters';
import type {
    LocationCapabilities,
    LocationFilters,
    LocationRow,
} from '@/types/locations';
import { locationSortValues } from './locationDirectoryConfig';

export function locationFilterQuery(filters: LocationFilters) {
    return {
        search: filters.search.trim() || undefined,
        type: filters.type ?? undefined,
        status: filters.status ?? undefined,
        has_floors: filters.has_floors ? 1 : undefined,
        has_rooms: filters.has_rooms ? 1 : undefined,
        sort: filters.sort,
    };
}

export function useLocationDirectory(
    props: Pick<LocationCapabilities, 'canViewFloors' | 'canViewRooms'> & {
        filters: LocationFilters;
        organization: { id: number };
    },
) {
    const filters = reactive<LocationFilters>({ ...props.filters });
    const selected = ref<LocationRow | null>(null);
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
            locationFilterQuery(filters),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }
    function applyFilter(key: string, value: FilterValue) {
        if (
            key === 'type' &&
            (value === null || value === 'internal' || value === 'external')
        )
            filters.type = value;
        else if (
            key === 'status' &&
            (value === null || value === 'active' || value === 'inactive')
        )
            filters.status = value;
        else if (key === 'has_floors' && typeof value === 'boolean')
            filters.has_floors = value;
        else if (key === 'has_rooms' && typeof value === 'boolean')
            filters.has_rooms = value;
        else return;
        search();
    }
    function sortBy(value: string) {
        const sort = locationSortValues(props).find(
            (option) => option === value,
        );
        if (!sort) return;
        filters.sort = sort;
        search();
    }
    function reset() {
        Object.assign(filters, {
            search: '',
            type: null,
            status: null,
            has_floors: false,
            has_rooms: false,
            sort: 'newest',
        });
        search();
    }
    function showModal(row: LocationRow | null, remove = false) {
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
        reset,
        applyFilter,
        sortBy,
        showModal,
    };
}
