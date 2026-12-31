import { effectScope, reactive } from 'vue';
import { expect, it } from 'vite-plus/test';
import {
    shelfDialogOpen,
    useShelfItemDialogs,
} from '@/components/shelves/useShelfItemDialogs';
import type { ContainerContentRow } from '@/types/containers';

const item = { id: 41, name: 'Cable' };
const row = {
    ...item,
    placementId: 92,
    canEditQuantity: true,
    canRemove: true,
} as ContainerContentRow;

function setup(canManage = true) {
    const scope = effectScope();
    const props = reactive({
        target: { organization: 1, equipment: 2, shelf: 3 },
        canManage,
    });
    const state = scope.run(() => useShelfItemDialogs(props))!;
    return { props, scope, ...state };
}

it('hands off selection to the placement dialog without stale close events', () => {
    const { scope, dialog, openPicker, chooseItem } = setup();
    const pickOpen = shelfDialogOpen(dialog, 'pick');
    const placeOpen = shelfDialogOpen(dialog, 'place');
    openPicker();
    expect(pickOpen.value).toBe(true);
    pickOpen.value = false;
    chooseItem(item);
    expect(dialog.value).toEqual({ kind: 'place', open: true, item });
    pickOpen.value = false;
    expect(placeOpen.value).toBe(true);
    placeOpen.value = false;
    expect(dialog.value).toMatchObject({ kind: 'place', open: false });
    scope.stop();
});

it('keeps quantity and removal mutually exclusive, respecting row permissions', () => {
    const { scope, dialog, editQuantity, removePlacement } = setup();
    editQuantity({ ...row, canEditQuantity: false });
    expect(dialog.value).toBeNull();
    removePlacement({ ...row, canRemove: false });
    expect(dialog.value).toBeNull();
    editQuantity(row);
    expect(dialog.value).toMatchObject({
        kind: 'quantity',
        row: { placementId: 92 },
    });
    removePlacement(row);
    expect(dialog.value).toMatchObject({
        kind: 'remove',
        row: { placementId: 92 },
    });
    scope.stop();
});

it('does not open unauthorized operations or keep stale state after scope or grant changes', () => {
    const {
        scope,
        props,
        dialog,
        openPicker,
        chooseItem,
        editQuantity,
        removePlacement,
    } = setup(false);
    openPicker();
    chooseItem(item);
    editQuantity(row);
    removePlacement(row);
    expect(dialog.value).toBeNull();
    props.canManage = true;
    openPicker();
    props.target = { ...props.target };
    expect(dialog.value?.kind).toBe('pick');
    props.target.shelf = 4;
    expect(dialog.value).toBeNull();
    chooseItem(item);
    expect(dialog.value).toBeNull();
    removePlacement(row);
    props.canManage = false;
    expect(dialog.value).toBeNull();
    scope.stop();
});
