import { computed, shallowReactive, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { useDirectoryEditor } from '@/components/directory/useDirectoryEditor';
import {
    duplicate,
    defaultMethod as makeDefault,
    destroy,
} from '@/routes/print-templates';
import type { PrintTemplate } from '@/components/stickers/engine/types';
import type { PrintTemplateDirectoryProps } from '@/types/print-templates';
import type { DeleteConfirmation } from '@/types/delete-confirmation';

export const printTemplateDeleteDefinition: DeleteConfirmation = {
    titleKey: 'stickers.delete_template',
    descriptionKey: 'stickers.delete_confirm',
    noticeKeys: [],
    icon: 'trash-2',
    confirmLabelKey: 'access.delete',
    cancelLabelKey: 'access.cancel',
    passwordLabelKey: null,
};

type Context = Pick<
    PrintTemplateDirectoryProps,
    'canCreate' | 'canEdit' | 'canDelete'
> & { organization: { id: number } };

export function usePrintTemplateDialogs(props: Context) {
    const { editor, showEditor } = useDirectoryEditor<PrintTemplate>(props);
    const paletteEditor = shallowReactive<{
        open: boolean;
        row: PrintTemplate | null;
    }>({ open: false, row: null });
    const args = (row: PrintTemplate) => ({
        organization: props.organization.id,
        template: Number(row.id),
    });
    const removeUrl = computed(() =>
        editor.row && editor.removing ? destroy.url(args(editor.row)) : '',
    );

    function edit(row: PrintTemplate | null = null) {
        if (row?.is_system || (row ? !props.canEdit : !props.canCreate)) return;
        paletteEditor.open = false;
        showEditor(row);
    }
    function remove(row: PrintTemplate) {
        if (row.is_system || !props.canDelete) return;
        paletteEditor.open = false;
        showEditor(row, true);
    }
    function action(row: PrintTemplate, key: string) {
        if (key === 'palette' && props.canEdit) {
            editor.open = false;
            paletteEditor.row = row;
            paletteEditor.open = true;
        } else if (key === 'duplicate' && props.canCreate) {
            router.post(duplicate.url(args(row)), {}, { preserveScroll: true });
        } else if (key === 'default' && props.canEdit && !row.is_default) {
            router.post(
                makeDefault.url(args(row)),
                {},
                { preserveScroll: true },
            );
        }
    }
    watch(
        [
            () => props.organization.id,
            () => props.canCreate,
            () => props.canEdit,
            () => props.canDelete,
        ],
        () => {
            Object.assign(paletteEditor, { open: false, row: null });
            Object.assign(editor, { open: false, row: null, removing: false });
        },
        { flush: 'sync' },
    );
    return { editor, paletteEditor, edit, remove, action, removeUrl };
}
