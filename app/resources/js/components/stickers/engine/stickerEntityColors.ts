const ITEM_TYPE_BULLET_COLORS: Record<string, string> = {
    perishable: '#d97706',
    serialized: '#059669',
    bundle: '#4f46e5',
    consumable: '#0d9488',
    variant: '#9333ea',
    digital: '#0891b2',
    combination: '#7c3aed',
};

const DEFAULT_BULLET_COLOR = '#0284c7';

export function getItemTypeTheme(type?: string | null): {
    bulletColor: string;
} {
    return {
        bulletColor:
            (type && ITEM_TYPE_BULLET_COLORS[type]) || DEFAULT_BULLET_COLOR,
    };
}

export const STICKER_ENTITY_TYPES = [
    { type: 'location', icon: 'map-pin', defaultColor: '#d97706' },
    { type: 'floor', icon: 'layers', defaultColor: '#4f46e5' },
    { type: 'room', icon: 'door-closed', defaultColor: '#0891b2' },
    { type: 'equipment', icon: 'server', defaultColor: '#7c3aed' },
    { type: 'shelf', icon: 'archive', defaultColor: '#0d9488' },
    { type: 'container', icon: 'package', defaultColor: '#0284c7' },
    { type: 'item', icon: 'box', defaultColor: '#059669' },
    { type: 'serial_number', icon: 'hash', defaultColor: '#2563eb' },
] as const;

export type StickerEntityType = (typeof STICKER_ENTITY_TYPES)[number]['type'];

// Derive the defaults from the entity definitions rather than maintaining two palettes.
export const DEFAULT_ENTITY_COLORS: Record<string, string> = Object.fromEntries(
    STICKER_ENTITY_TYPES.map(({ type, defaultColor }) => [type, defaultColor]),
);
