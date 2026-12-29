import { expect, it } from 'vite-plus/test';
import { effectScope, nextTick, reactive } from 'vue';
import { useEquipmentStructureDialog } from '@/components/equipment/useEquipmentStructureDialog';
import type {
    EquipmentContext,
    EquipmentRow,
    EquipmentSection,
    EquipmentShelf,
} from '@/types/equipment';

const shelf = (id: number, order: number): EquipmentShelf => ({
    id,
    name: 'Shelf ' + id,
    order,
    dimension: { width: 300, height: 300, depth: 300 },
    thickness: null,
    edit: { friendly_name: 'Shelf ' + id, order_position: order },
    objects: [],
});
const section = (id: number, shelves: EquipmentShelf[]): EquipmentSection => ({
    id,
    name: 'Section ' + id,
    code: 'left',
    dimension: { width: 300, height: 600, depth: 300 },
    thickness: null,
    edit: { section: 'left', friendly_name: 'Section ' + id },
    shelves,
});
const props = () =>
    reactive({
        context: {
            organization: { id: 10 },
            canEdit: true,
            canCreateShelf: true,
            canEditShelf: true,
            canDeleteShelf: true,
        } as EquipmentContext,
        equipment: { id: 20 } as EquipmentRow,
    });

it('chooses the exact section or shelf route and mode and uses the next order value', () => {
    const scope = effectScope();
    try {
        const dialog = scope.run(() => useEquipmentStructureDialog(props()))!;
        const row = section(30, [shelf(40, 3), shelf(41, 7)]);
        dialog.editSection();
        expect(dialog.open.value).toBe(true);
        expect(dialog.mode.value).toBe('create');
        expect(dialog.url.value).toBe('/equipments/10/20/sections');
        expect(dialog.initial.value).toMatchObject({
            section: '',
            friendly_name: '',
            dimension: null,
        });
        dialog.editSection(row);
        expect(dialog.mode.value).toBe('edit');
        expect(dialog.url.value).toBe('/equipments/10/20/sections/30');
        expect(dialog.initial.value).toEqual(row.edit);
        dialog.editShelf(row);
        expect(dialog.mode.value).toBe('create');
        expect(dialog.url.value).toBe('/equipments/10/20/sections/30/shelves');
        expect(dialog.initial.value).toMatchObject({
            order_position: 8,
            wall_left: false,
            wall_top_color: null,
        });
        dialog.editShelf(row, row.shelves[1]);
        expect(dialog.mode.value).toBe('edit');
        expect(dialog.url.value).toBe(
            '/equipments/10/20/sections/30/shelves/41',
        );
        expect(dialog.initial.value).toEqual(row.shelves[1].edit);
        dialog.editShelf(row, row.shelves[1], true);
        expect(dialog.target.value.removing).toBe(true);
        expect(dialog.row.value?.id).toBe(41);
        expect(dialog.url.value).toBe(
            '/equipments/10/20/sections/30/shelves/41',
        );
    } finally {
        scope.stop();
    }
});

it('blocks nonempty section deletion and unavailable actions and resets on organization change', async () => {
    const input = props();
    const scope = effectScope();
    try {
        const dialog = scope.run(() => useEquipmentStructureDialog(input))!;
        const row = section(30, [shelf(40, 1)]);
        dialog.editSection(row, true);
        expect(dialog.open.value).toBe(false);
        dialog.editSection(section(31, []), true);
        expect(dialog.target.value.removing).toBe(true);
        expect(dialog.url.value).toBe('/equipments/10/20/sections/31');
        dialog.open.value = false;
        input.context.canDeleteShelf = false;
        dialog.editShelf(row, row.shelves[0], true);
        expect(dialog.open.value).toBe(false);
        input.context.canCreateShelf = false;
        dialog.editShelf(row);
        expect(dialog.open.value).toBe(false);
        dialog.editShelf(row, row.shelves[0]);
        expect(dialog.open.value).toBe(true);
        input.context.organization.id = 11;
        await nextTick();
        expect(dialog.open.value).toBe(false);
        expect(dialog.row.value).toBeNull();
        expect(dialog.url.value).toBe('/equipments/11/20/sections');
    } finally {
        scope.stop();
    }
});
