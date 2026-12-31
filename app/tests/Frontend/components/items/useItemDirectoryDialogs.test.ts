import { effectScope, reactive } from 'vue';
import { expect, it, vi } from 'vite-plus/test';
import { useItemDirectoryDialogs } from '@/components/items/useItemDirectoryDialogs';
import { useItemDirectoryActions } from '@/components/items/useItemDirectoryActions';
import type { ItemRow } from '@/types/items';

const { queue } = vi.hoisted(() => ({
    queue: { has: vi.fn(() => false), add: vi.fn(), toggle: vi.fn() },
}));
vi.mock('@/components/stickers/usePrintQueue', () => ({
    usePrintQueue: () => queue,
}));
vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));

const row: ItemRow = {
    id: 15,
    name: 'Item',
    description: null,
    icon: 'package',
    image: null,
    imageHeader: null,
    ean: null,
    quantity: '1',
    bundleMode: null,
    variantGroupId: null,
    unit: null,
    brand: null,
    itemType: null,
    country: null,
    categoryNames: [],
    tagNames: [],
    dimension: null,
    expiresAt: null,
    batchNumber: null,
    href: '/items/1/15',
    attributes: [],
    canQuickPlace: true,
};

it('opens editor modes and only allows the permitted placement destinations for available stock', () => {
    const context = reactive({
        organization: { id: 1, name: 'First' },
        canCreate: true,
        canEdit: true,
        canDelete: true,
        quickPlacement: { container: true, room: false },
    });
    const scope = effectScope();
    const dialogs = scope.run(() => useItemDirectoryDialogs(context))!;
    dialogs.showEditor(null);
    expect(dialogs.editor).toEqual({ open: true, row: null, removing: false });
    dialogs.showEditor(row);
    expect(dialogs.editor.row).toBe(row);
    expect(dialogs.editor.removing).toBe(false);
    dialogs.showEditor(row, true);
    expect(dialogs.editor.removing).toBe(true);
    expect(dialogs.placementActionsFor(row).map(({ key }) => key)).toEqual([
        'container',
    ]);
    expect(
        dialogs.placementActionsFor({ ...row, canQuickPlace: false }),
    ).toEqual([]);
    dialogs.showPlacement(row, 'room');
    dialogs.showPlacement(row, 'invalid');
    dialogs.showPlacement({ ...row, canQuickPlace: false }, 'container');
    expect(dialogs.placement.open).toBe(false);
    dialogs.showPlacement(row, 'container');
    expect(dialogs.placement).toEqual({
        open: true,
        item: row,
        destination: 'container',
    });
    context.quickPlacement.room = true;
    expect(dialogs.placementActionsFor(row).map(({ key }) => key)).toEqual([
        'container',
        'room',
    ]);
    dialogs.showPlacement(row, 'room');
    expect(dialogs.placement.destination).toBe('room');
    context.organization = { id: 2, name: 'Second' };
    expect(dialogs.editor).toEqual({ open: false, row: null, removing: false });
    expect(dialogs.placement.open).toBe(false);
    expect(dialogs.placement.item).toBeNull();
    context.canCreate = context.canEdit = context.canDelete = false;
    dialogs.showEditor(null);
    dialogs.showEditor(row);
    dialogs.showEditor(row, true);
    expect(dialogs.editor.open).toBe(false);
    scope.stop();
});

it('combines item placement and printing actions without opening the wrong dialog', () => {
    const scope = effectScope();
    const context = reactive({
        organization: { id: 1, name: 'First' },
        canCreate: true,
        canEdit: true,
        canDelete: true,
        quickPlacement: { container: true },
    });
    const actions = scope.run(() => useItemDirectoryActions(context))!;
    expect(actions.actionsFor(row).map(({ key }) => key)).toEqual([
        'container',
        'print',
    ]);
    expect(actions.actionsFor(row).at(-1)?.label).toBe('stickers.add_queue');
    queue.has.mockReturnValue(true);
    expect(actions.actionsFor(row).at(-1)?.label).toBe('stickers.remove_queue');
    actions.performAction(row, 'print');
    expect(queue.toggle).toHaveBeenCalledWith({ type: 'item', id: row.id });
    expect(actions.placement.open).toBe(false);
    actions.performAction(row, 'container');
    expect(actions.placement.open).toBe(true);
    actions.addPrintSelection([row.id, 16]);
    expect(queue.add).toHaveBeenCalledWith({ type: 'item', id: row.id });
    expect(queue.add).toHaveBeenCalledWith({ type: 'item', id: 16 });
    scope.stop();
});
