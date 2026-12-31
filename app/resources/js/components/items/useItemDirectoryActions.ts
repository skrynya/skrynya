import { usePrintQueue } from '@/components/stickers/usePrintQueue';
import { useItemDirectoryDialogs } from './useItemDirectoryDialogs';
import { __ } from '@/composables/useTranslation';
import type { ItemDirectoryProps, ItemRow } from '@/types/items';
import type { DirectoryRowAction } from '@/types/ui';

type Context = Pick<
    ItemDirectoryProps,
    'organization' | 'canCreate' | 'canEdit' | 'canDelete' | 'quickPlacement'
>;

export function useItemDirectoryActions(props: Context) {
    const queue = usePrintQueue(() => props.organization.id);
    const dialogs = useItemDirectoryDialogs(props);

    function actionsFor(item: ItemRow): DirectoryRowAction[] {
        return [
            ...dialogs.placementActionsFor(item),
            {
                key: 'print',
                label: __(
                    queue.has({ type: 'item', id: item.id })
                        ? 'stickers.remove_queue'
                        : 'stickers.add_queue',
                ),
                icon: 'printer',
            },
        ];
    }

    function performAction(item: ItemRow, action: string) {
        if (action === 'print') queue.toggle({ type: 'item', id: item.id });
        else dialogs.showPlacement(item, action);
    }

    function addPrintSelection(ids: readonly number[]) {
        ids.forEach((id) => queue.add({ type: 'item', id }));
    }

    return { ...dialogs, actionsFor, performAction, addPrintSelection };
}
