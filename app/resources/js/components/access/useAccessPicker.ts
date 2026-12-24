import { computed, ref, watch } from 'vue';
import type { Ref } from 'vue';
import { useGroupCollapse } from '@/composables/useGroupCollapse';
import {
    groupPermissions,
    operationPresentation,
} from '@/lib/accessPermissions';
import type { AccessOption } from '@/types/access';

type PickerProps = {
    options: AccessOption[];
    grouped?: boolean;
    disabled?: boolean;
};

export type PickerItem = AccessOption & {
    label: string;
    checked: boolean;
};

export type PickerGroup = {
    key: string;
    label: string;
    icon: string;
    items: PickerItem[];
    canToggle: boolean;
    allSelected: boolean;
};

export function useAccessPicker(props: PickerProps, chosen: Ref<number[]>) {
    const search = ref('');
    const { isOpen, setOpen, reset } = useGroupCollapse();
    const selectedIds = computed(() => new Set(chosen.value));

    watch(search, reset);

    const groups = computed<PickerGroup[]>(() => {
        const query = search.value.toLowerCase();
        const source = props.grouped
            ? groupPermissions(props.options)
            : [{ key: '', label: '', icon: '', items: props.options }];

        return source.flatMap((group) => {
            const items = group.items
                .map((option) => ({
                    ...option,
                    label: props.grouped
                        ? operationPresentation(
                              option.name,
                              option.presentation,
                          ).label
                        : option.name,
                    checked: selectedIds.value.has(option.id),
                }))
                .filter((option) => {
                    const searchable = props.grouped
                        ? [option.name, group.label, option.label].join(' ')
                        : option.name;
                    return searchable.toLowerCase().includes(query);
                });

            if (!items.length) return [];

            const assignable = items.filter((item) => item.assignable);
            return [
                {
                    key: group.key,
                    label: group.label,
                    icon: group.icon,
                    items,
                    canToggle: assignable.length > 0,
                    allSelected: assignable.every((item) => item.checked),
                },
            ];
        });
    });

    function toggle(id: number, checked: boolean) {
        if (
            props.disabled ||
            !props.options.some(
                (option) => option.id === id && option.assignable,
            )
        )
            return;

        const next = new Set(chosen.value);
        if (checked) next.add(id);
        else next.delete(id);
        chosen.value = [...next];
    }

    function toggleGroup(key: string) {
        if (props.disabled) return;

        const group = groups.value.find((entry) => entry.key === key);
        if (!group?.canToggle) return;

        const next = new Set(chosen.value);
        for (const item of group.items) {
            if (!item.assignable) continue;
            if (group.allSelected) next.delete(item.id);
            else next.add(item.id);
        }
        chosen.value = [...next];
    }

    return { search, groups, isOpen, setOpen, toggle, toggleGroup };
}
