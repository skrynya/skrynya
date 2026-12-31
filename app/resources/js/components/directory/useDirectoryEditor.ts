import { shallowReactive, watch } from 'vue';

type EditorContext = {
    organization: { id: number };
    canCreate: boolean;
    canEdit: boolean;
    canDelete?: boolean;
};

export function useDirectoryEditor<Row extends object>(props: EditorContext) {
    const editor = shallowReactive<{
        open: boolean;
        row: Row | null;
        removing: boolean;
    }>({
        open: false,
        row: null,
        removing: false,
    });

    function showEditor(row: Row | null, removing = false) {
        if (
            removing
                ? !row || !props.canDelete
                : row
                  ? !props.canEdit
                  : !props.canCreate
        )
            return;
        editor.row = row;
        editor.removing = removing;
        editor.open = true;
    }

    watch(
        () => props.organization.id,
        () => {
            editor.open = false;
            editor.row = null;
            editor.removing = false;
        },
        { flush: 'sync' },
    );

    return { editor, showEditor };
}
