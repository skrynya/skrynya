import { computed, ref, toValue, type MaybeRefOrGetter, type Ref } from 'vue';
import type { SchemaField } from '@/types/form-schema';
import {
    schemaOptionMatches,
    useSchemaOptionAvatars,
} from './useSchemaOptionAvatars';

export type MultiSelectValue = string | number;
export type MultiSelectOption = SchemaField['options'][number] & {
    selected: boolean;
    icon?: string | null;
    image?: string | null;
    flag?: string | null;
    color?: string | null;
    foregroundColor?: string | null;
};

export function useSchemaMultiSelect(
    field: MaybeRefOrGetter<SchemaField>,
    value: Ref<MultiSelectValue[]>,
    disabled: MaybeRefOrGetter<boolean | undefined> = false,
) {
    const search = ref('');
    const { fallback, avatar } = useSchemaOptionAvatars(field);
    const selectedIds = computed(() => new Set(value.value.map(String)));
    const options = computed<MultiSelectOption[]>(() =>
        toValue(field).options.map((option) => ({
            ...option,
            selected: selectedIds.value.has(String(option.value)),
            icon: avatar(option.value)?.icon,
            image: avatar(option.value)?.image,
            flag: avatar(option.value)?.flag,
            color: avatar(option.value)?.color,
            foregroundColor: avatar(option.value)?.foregroundColor,
        })),
    );
    const selected = computed(() =>
        options.value.filter((option) => option.selected),
    );
    const choices = computed(() => {
        return options.value.filter(
            (option) =>
                !option.selected &&
                schemaOptionMatches(option, search.value, option.flag),
        );
    });

    function toggle(option: MultiSelectValue) {
        if (toValue(disabled)) return;
        value.value = selectedIds.value.has(String(option))
            ? value.value.filter((item) => String(item) !== String(option))
            : [...value.value, option];
    }

    return { search, fallback, selected, choices, toggle };
}
