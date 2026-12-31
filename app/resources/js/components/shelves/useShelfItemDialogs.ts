import { computed, ref, watch, type Ref } from 'vue';
import type { ContainerContentRow } from '@/types/containers';
import type { ShelfRoute } from '@/types/shelves';

type ItemChoice = { id: number; name: string };
export type ShelfItemDialog =
    | { kind: 'pick'; open: boolean }
    | { kind: 'place'; open: boolean; item: ItemChoice }
    | { kind: 'quantity' | 'remove'; open: boolean; row: ContainerContentRow };

type Context = { target: ShelfRoute; canManage: boolean };

/** Ignore late close events emitted by a dialog that has already been replaced. */
export function shelfDialogOpen(
    dialog: Ref<ShelfItemDialog | null>,
    kind: ShelfItemDialog['kind'],
) {
    return computed({
        get: () => dialog.value?.kind === kind && dialog.value.open,
        set: (open: boolean) => {
            if (dialog.value?.kind === kind)
                dialog.value = { ...dialog.value, open };
        },
    });
}

export function useShelfItemDialogs(props: Context) {
    const dialog = ref<ShelfItemDialog | null>(null);

    function openPicker() {
        if (props.canManage) dialog.value = { kind: 'pick', open: true };
    }
    function chooseItem(item: ItemChoice) {
        if (props.canManage && dialog.value?.kind === 'pick') {
            dialog.value = { kind: 'place', open: true, item };
        }
    }
    function editQuantity(row: ContainerContentRow) {
        if (props.canManage && row.canEditQuantity) {
            dialog.value = { kind: 'quantity', open: true, row };
        }
    }
    function removePlacement(row: ContainerContentRow) {
        if (props.canManage && row.canRemove) {
            dialog.value = { kind: 'remove', open: true, row };
        }
    }

    watch(
        [
            () => props.target.organization,
            () => props.target.equipment,
            () => props.target.shelf,
            () => props.canManage,
        ],
        () => {
            dialog.value = null;
        },
        { flush: 'sync' },
    );

    return { dialog, openPicker, chooseItem, editQuantity, removePlacement };
}
