import { computed, ref, shallowRef, watch } from 'vue';
import type {
    EquipmentContext,
    EquipmentRow,
    EquipmentSection,
    EquipmentShelf,
} from '@/types/equipment';
import type { SchemaValues } from '@/types/form-schema';
import {
    store as storeSection,
    update as updateSection,
    destroy as destroySection,
} from '@/routes/equipments/sections';
import {
    store as storeShelf,
    update as updateShelf,
    destroy as destroyShelf,
} from '@/routes/equipments/shelves';

export type EquipmentStructureTarget =
    | { kind: 'section'; section: EquipmentSection | null; removing: boolean }
    | {
          kind: 'shelf';
          section: EquipmentSection;
          shelf: EquipmentShelf | null;
          removing: boolean;
      };

const defaultTarget = (): EquipmentStructureTarget => ({
    kind: 'section',
    section: null,
    removing: false,
});
const sectionDefaults = (): SchemaValues => ({
    section: '',
    friendly_name: '',
    dimension: null,
    thickness_mm: null,
});
const shelfDefaults = (section: EquipmentSection): SchemaValues => ({
    wall_left: false,
    wall_right: false,
    wall_top: false,
    wall_left_color: null,
    wall_right_color: null,
    wall_top_color: null,
    order_position: Math.max(0, ...section.shelves.map((s) => s.order)) + 1,
    dimension: null,
    thickness_mm: null,
});

export function useEquipmentStructureDialog(props: {
    context: EquipmentContext;
    equipment: EquipmentRow;
}) {
    const open = ref(false);
    const target = shallowRef<EquipmentStructureTarget>(defaultTarget());
    const row = computed(() =>
        target.value.kind === 'section'
            ? target.value.section
            : target.value.shelf,
    );
    const mode = computed(() =>
        row.value ? ('edit' as const) : ('create' as const),
    );
    const initial = computed(
        () =>
            row.value?.edit ??
            (target.value.kind === 'section'
                ? sectionDefaults()
                : shelfDefaults(target.value.section)),
    );
    const url = computed(() => {
        const base = {
            organization: props.context.organization.id,
            equipment: props.equipment.id,
        };
        const current = target.value;
        if (current.kind === 'section') {
            if (!current.section) return storeSection.url(base);
            return (current.removing ? destroySection : updateSection).url({
                ...base,
                section: current.section.id,
            });
        }
        const parent = { ...base, section: current.section.id };
        if (!current.shelf) return storeShelf.url(parent);
        return (current.removing ? destroyShelf : updateShelf).url({
            ...parent,
            shelf: current.shelf.id,
        });
    });

    function editSection(
        section: EquipmentSection | null = null,
        removing = false,
    ) {
        if (
            !props.context.canEdit ||
            (removing && (!section || section.shelves.length > 0))
        )
            return;
        target.value = { kind: 'section', section, removing };
        open.value = true;
    }
    function editShelf(
        section: EquipmentSection,
        shelf: EquipmentShelf | null = null,
        removing = false,
    ) {
        if (
            removing
                ? !shelf || !props.context.canDeleteShelf
                : shelf
                  ? !props.context.canEditShelf
                  : !props.context.canCreateShelf
        )
            return;
        target.value = { kind: 'shelf', section, shelf, removing };
        open.value = true;
    }
    watch(
        [() => props.context.organization.id, () => props.equipment.id],
        () => {
            open.value = false;
            target.value = defaultTarget();
        },
    );
    return { open, target, row, mode, initial, url, editSection, editShelf };
}
