import { computed, shallowReactive, watch } from 'vue';
import { useDirectoryEditor } from '@/components/directory/useDirectoryEditor';
import { __ } from '@/composables/useTranslation';
import type {
    ItemDirectoryProps,
    ItemRow,
    PlacementDestination,
} from '@/types/items';
import type { DirectoryRowAction } from '@/types/ui';

type DialogContext = Pick<
    ItemDirectoryProps,
    'organization' | 'canCreate' | 'canEdit' | 'canDelete' | 'quickPlacement'
>;

const destinations = [
    { key: 'container', label: 'item.quick_add_to_container', icon: 'box' },
    {
        key: 'room',
        label: 'item.quick_add_to_room',
        icon: 'fluent:conference-room-28-filled',
    },
    { key: 'equipment', label: 'equipment.place_equipment', icon: 'archive' },
    { key: 'shelf', label: 'equipment.place_shelf', icon: 'shelving-unit' },
] as const;

export function useItemDirectoryDialogs(props: DialogContext) {
    const { editor, showEditor } = useDirectoryEditor<ItemRow>(props);
    const placement = shallowReactive<{
        open: boolean;
        item: ItemRow | null;
        destination: PlacementDestination;
    }>({
        open: false,
        item: null,
        destination: 'container',
    });
    const actions = computed<DirectoryRowAction[]>(() =>
        destinations
            .filter(({ key }) => props.quickPlacement?.[key])
            .map(({ key, label, icon }) => ({ key, label: __(label), icon })),
    );

    function placementActionsFor(item: ItemRow): DirectoryRowAction[] {
        return item.canQuickPlace ? actions.value : [];
    }

    function showPlacement(item: ItemRow, destination: string) {
        if (
            destination !== 'container' &&
            destination !== 'room' &&
            destination !== 'equipment' &&
            destination !== 'shelf'
        )
            return;
        if (!props.quickPlacement?.[destination] || !item.canQuickPlace) return;
        placement.item = item;
        placement.destination = destination;
        placement.open = true;
    }

    watch(
        () => props.organization.id,
        () => {
            placement.open = false;
            placement.item = null;
        },
        { flush: 'sync' },
    );

    return {
        editor,
        placement,
        showEditor,
        placementActionsFor,
        showPlacement,
    };
}
