import { __ } from '@/composables/useTranslation';
import type { PrintableEntity } from './types';
import {
    resolveContainerStickerLabel,
    type StickerLabelSource,
} from './containerStickerLabel';

export function getLocalizedEntityType(type?: string | null): string {
    if (!type) return '';
    const lower = type.toLowerCase();
    const commonKey = `stickers.entity_${lower}`;
    const transVal = __(commonKey);
    if (transVal && transVal !== commonKey) {
        return transVal;
    }
    const rootKey = `entity_${lower}`;
    const rootVal = __(rootKey);
    if (rootVal && rootVal !== rootKey) {
        return rootVal;
    }
    return type;
}

/**
 * Serial-number labels use the item name; container labels use the actual container type.
 */
export function getStickerHeaderBadgeText(
    item?: PrintableEntity | StickerLabelSource | null,
): string {
    if (!item) return '';
    const type = item.type?.toLowerCase();
    if (type === 'serial_number') return getLocalizedEntityType('item');
    if (type === 'container') {
        return (
            resolveContainerStickerLabel(item) ??
            getLocalizedEntityType('container')
        );
    }
    return getLocalizedEntityType(item.type);
}
