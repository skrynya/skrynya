import { reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { organization } from '@/routes/rooms';
import type { RoomFilters, RoomRow } from '@/types/rooms';
import type { FilterValue } from '@/types/directory-filters';
import { ROOM_FLAGS, ROOM_SORTS } from './roomDirectoryConfig';

export function roomFilterQuery(filters: RoomFilters) {
    return {
        search: filters.search.trim() || undefined,
        location_id: filters.location_id ?? undefined,
        floor_id: filters.floor_id ?? undefined,
        status: filters.status ?? undefined,
        sort: filters.sort,
        ...Object.fromEntries(
            ROOM_FLAGS.map((key) => [key, filters[key] ? 1 : undefined]),
        ),
    };
}
export function useRoomDirectory(props: {
    filters: RoomFilters;
    organization: { id: number };
}) {
    const filters = reactive({ ...props.filters });
    const selected = ref<RoomRow | null>(null);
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
            roomFilterQuery(filters),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }
    function applyFilter(key: string, value: FilterValue) {
        if (
            key === 'location_id' &&
            (value === null || typeof value === 'number')
        ) {
            filters.location_id = value;
            filters.floor_id = null;
        } else if (
            key === 'floor_id' &&
            (value === null || typeof value === 'number')
        ) {
            filters.floor_id = value;
        } else if (
            key === 'status' &&
            (value === null || value === 'active' || value === 'inactive')
        ) {
            filters.status = value;
        } else {
            const flag = ROOM_FLAGS.find((flag) => flag === key);
            if (flag && typeof value === 'boolean') filters[flag] = value;
            else return;
        }
        search();
    }
    function sortBy(value: string) {
        const option = ROOM_SORTS.find((sort) => sort.value === value);
        if (!option) return;
        filters.sort = option.value;
        search();
    }
    function reset() {
        Object.assign(filters, {
            search: '',
            location_id: null,
            floor_id: null,
            status: null,
            sort: 'number-asc',
            ...Object.fromEntries(ROOM_FLAGS.map((flag) => [flag, false])),
        });
        search();
    }
    function showModal(row: RoomRow | null, remove = false) {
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
