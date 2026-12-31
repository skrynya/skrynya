export const stickerTypes = [
    'item',
    'serial_number',
    'container',
    'equipment',
    'shelf',
    'location',
    'floor',
    'room',
] as const;
export type StickerType = (typeof stickerTypes)[number];
export type StickerIdentity = { type: StickerType; id: number };
export const stickerKey = (value: StickerIdentity) =>
    value.type + ':' + value.id;
export const stickerIcons: Record<StickerType, string> = {
    item: 'package',
    serial_number: 'hash',
    container: 'box',
    equipment: 'archive',
    shelf: 'shelving-unit',
    location: 'map-pin',
    floor: 'layers',
    room: 'fluent:conference-room-28-filled',
};
