import { reactive, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import type { FilterValue } from '@/types/directory-filters';

type QueryContext<Filters> = {
    organization: { id: number };
    filters: Filters;
};

/** Synchronize the editable query with Inertia and preserve workspace scope. */
export function useDirectoryQuery<Filters extends Record<string, FilterValue>>(
    props: QueryContext<Filters>,
    href: (organizationId: number) => string,
    include: (key: string, value: FilterValue) => boolean = () => true,
) {
    const filters = reactive({ ...props.filters }) as Filters;
    watch(
        () => props.filters,
        (next) => {
            for (const key of Object.keys(filters)) {
                if (!Object.hasOwn(next, key)) delete filters[key];
            }
            Object.assign(filters, next);
        },
    );
    function search() {
        router.get(
            href(props.organization.id),
            Object.fromEntries(
                Object.entries(filters).filter(
                    ([key, value]) =>
                        value != null && value !== '' && include(key, value),
                ),
            ),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }
    return { filters, search };
}
