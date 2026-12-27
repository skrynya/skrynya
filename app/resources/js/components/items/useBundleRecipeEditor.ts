import { computed, ref, watch, type Ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { saveBundle } from '@/routes/items';
import type { BundleDetail, BundleMode } from '@/types/items';
import { useBundleComponentSearch } from './useBundleComponentSearch';

export function useBundleRecipeEditor(
    props: Readonly<{
        organizationId: number;
        itemId: number;
        bundle: BundleDetail;
        allowed: boolean;
    }>,
    open: Ref<boolean>,
) {
    const routeArgs = computed(() => ({
        organization: props.organizationId,
        item: props.itemId,
    }));
    const recipe = useForm<{
        mode: BundleMode;
        components: { item_id: number; quantity: string }[];
    }>({ mode: props.bundle.mode, components: [] });
    const names = ref<Record<number, string>>({});
    const recipeErrors = computed(
        () => recipe.errors as Record<string, string>,
    );
    const { search, available, loading, searchError } =
        useBundleComponentSearch(open, routeArgs, () => recipe.mode);
    const options = computed(() => {
        const selectedIds = new Set(
            recipe.components.map((line) => line.item_id),
        );
        return available.value
            .filter((row) => !selectedIds.has(row.id))
            .map((row) => ({
                value: row.id,
                label: row.label,
                selected: false,
                disabled: false,
            }));
    });
    watch(
        open,
        (visible) => {
            if (!visible) return;
            recipe.clearErrors();
            recipe.mode = props.bundle.mode;
            recipe.components = props.bundle.components.map(
                ({ item_id, quantity }) => ({ item_id, quantity }),
            );
            names.value = Object.fromEntries(
                props.bundle.components.map((row) => [row.item_id, row.name]),
            );
            search.value = '';
        },
        { immediate: true },
    );
    function add(id: string | number) {
        if (!props.allowed || recipe.processing) return;
        const item = available.value.find((row) => row.id === Number(id));
        if (!item || recipe.components.some((row) => row.item_id === item.id))
            return;
        names.value[item.id] = item.label;
        recipe.components.push({ item_id: item.id, quantity: '1' });
    }
    function submit() {
        if (!props.allowed || recipe.processing) return;
        recipe.patch(saveBundle.url(routeArgs.value), {
            preserveScroll: true,
            onSuccess: () => {
                open.value = false;
            },
        });
    }
    function remove(itemId: number) {
        if (!props.allowed || recipe.processing) return;
        recipe.components = recipe.components.filter(
            (line) => line.item_id !== itemId,
        );
    }
    return {
        recipe,
        names,
        recipeErrors,
        search,
        loading,
        searchError,
        options,
        add,
        remove,
        submit,
    };
}
