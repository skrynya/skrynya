import { ref } from 'vue';
import { describe, expect, it } from 'vite-plus/test';
import { useChoiceOptionEditor } from '@/components/forms/useChoiceOptionEditor';
import { emptyChoiceOption } from '@/components/forms/choiceOptionEditor';

const option = (value: string) => ({
    ...emptyChoiceOption(),
    value,
    translations: { uk: value + ' UK' },
});

describe('choice option editor state', () => {
    it('keeps an unfinished new draft when editing and saving a chip', () => {
        const rows = ref([option('Steel')]);
        const editor = useChoiceOptionEditor(rows);
        editor.draft.value = {
            ...emptyChoiceOption(),
            value: 'Cotton',
            icon: 'shirt',
            color: '#123456',
        };
        const draft = { ...editor.draft.value };
        expect(editor.beginEdit(0)).toBe(true);
        editor.draft.value.value = 'Stainless steel';
        editor.update(0, { icon: 'tag' });
        editor.apply();
        expect(rows.value).toEqual([
            { ...option('Steel'), value: 'Stainless steel', icon: 'tag' },
        ]);
        expect(editor.draft.value).toEqual(draft);
        expect(editor.editing.value).toBeNull();
        editor.apply();
        expect(rows.value[1]).toEqual(draft);
        expect(editor.draft.value).toEqual(emptyChoiceOption());
    });

    it('keeps the edited row after a preceding chip is removed, and restores the draft on cancel', () => {
        const rows = ref([option('A'), option('B')]);
        const editor = useChoiceOptionEditor(rows);
        editor.draft.value.value = 'C';
        expect(editor.beginEdit(1)).toBe(true);
        editor.remove(0);
        expect(editor.editing.value).toBe(0);
        expect(editor.draft.value.value).toBe('B');
        editor.draft.value.value = 'Edited';
        editor.reset();
        expect(rows.value).toEqual([option('B')]);
        expect(editor.draft.value.value).toBe('C');
    });

    it('does not apply duplicate or invalid colors, and blocks mutations when disabled', () => {
        const rows = ref([option('A')]);
        const disabled = ref(false);
        const editor = useChoiceOptionEditor(rows, disabled);
        editor.draft.value.value = ' A ';
        expect(editor.duplicate.value).toBe(true);
        editor.apply();
        editor.draft.value.value = 'B';
        editor.draft.value.color = 'red';
        expect(editor.invalidColor.value).toBe(true);
        editor.apply();
        editor.draft.value.color = null;
        expect(editor.canApply.value).toBe(true);
        disabled.value = true;
        expect(editor.canApply.value).toBe(false);
        expect(editor.beginEdit(0)).toBe(false);
        editor.update(0, { icon: 'tag' });
        editor.remove(0);
        editor.apply();
        expect(rows.value).toEqual([option('A')]);
    });
});
