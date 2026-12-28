import { computed, ref, toValue, type MaybeRefOrGetter, type Ref } from 'vue';
import type { ChoiceOption } from '@/types/form-schema';
import {
    emptyChoiceOption,
    putChoiceOption,
    validOptionValue,
    validOptionColor,
} from './choiceOptionEditor';

export function useChoiceOptionEditor(
    rows: Ref<ChoiceOption[]>,
    disabled: MaybeRefOrGetter<boolean | undefined> = false,
) {
    const draft = ref(emptyChoiceOption());
    const editing = ref<number | null>(null);
    let newDraft = emptyChoiceOption();

    const duplicate = computed(
        () =>
            !!draft.value.value.trim() &&
            !validOptionValue(rows.value, draft.value.value, editing.value),
    );
    const invalidColor = computed(
        () =>
            !validOptionColor(draft.value.color) ||
            !validOptionColor(draft.value.foreground_color),
    );
    const canApply = computed(
        () =>
            !toValue(disabled) &&
            validOptionValue(rows.value, draft.value.value, editing.value) &&
            !invalidColor.value &&
            (editing.value !== null || rows.value.length < 200),
    );

    function reset() {
        draft.value = editing.value === null ? emptyChoiceOption() : newDraft;
        newDraft = emptyChoiceOption();
        editing.value = null;
    }
    function apply() {
        if (!canApply.value) return;
        const next = putChoiceOption(rows.value, draft.value, editing.value);
        if (!next) return;
        rows.value = next;
        reset();
    }
    function beginEdit(index: number): boolean {
        if (toValue(disabled) || editing.value !== null || !rows.value[index])
            return false;
        newDraft = draft.value;
        editing.value = index;
        draft.value = { ...rows.value[index]! };
        return true;
    }
    function update(index: number, patch: Partial<ChoiceOption>) {
        if (toValue(disabled) || !rows.value[index]) return;
        rows.value = rows.value.map((row, i) =>
            i === index ? { ...row, ...patch } : row,
        );
        if (editing.value === index) draft.value = { ...draft.value, ...patch };
    }
    function remove(index: number) {
        if (toValue(disabled) || !rows.value[index]) return;
        rows.value = rows.value.filter((_, i) => i !== index);
        if (editing.value === index) reset();
        else if (editing.value !== null && editing.value > index)
            editing.value--;
    }
    return {
        draft,
        editing,
        duplicate,
        invalidColor,
        canApply,
        reset,
        apply,
        beginEdit,
        update,
        remove,
    };
}
