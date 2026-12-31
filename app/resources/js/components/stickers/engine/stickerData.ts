import { __ } from '@/composables/useTranslation';
import type {
    DetailedChildContainer,
    DetailedContainedItem,
    DetailedContents,
    PrintableEntity,
} from './types';

/**
 * Extract the short abbreviation / symbol of a unit of measurement
 * (e.g., "шт" from "Штука (шт)" or "pcs" from "Piece (pcs)").
 */
export function resolveSafeString(val: any): string {
    if (!val) return '';
    if (typeof val === 'string') return val;
    if (typeof val === 'number') return String(val);
    if (typeof val === 'object') {
        const lang =
            typeof document !== 'undefined'
                ? document.documentElement.lang || 'uk'
                : 'uk';
        const str =
            val.translated_name ??
            val.name ??
            val.title ??
            val[lang] ??
            val.uk ??
            val.en ??
            Object.values(val)[0] ??
            '';
        return typeof str === 'object' ? resolveSafeString(str) : String(str);
    }
    return String(val);
}

export function extractShortUnit(unitObjOrString?: any): string {
    if (!unitObjOrString) return '';
    if (typeof unitObjOrString === 'object') {
        const short =
            unitObjOrString.translated_short_name ||
            unitObjOrString.short_name ||
            unitObjOrString.symbol;
        if (short && String(short).trim()) {
            return String(short).trim();
        }
        const full =
            unitObjOrString.translated_name || unitObjOrString.name || '';
        return extractShortUnit(full);
    }
    const str = String(unitObjOrString).trim();
    const match = str.match(/\(([^)]+)\)/);
    if (match && match[1]) {
        return match[1].trim();
    }
    return str;
}

export function getStatsBadges(
    item: PrintableEntity,
    showEan: boolean,
): Array<{ label: string; value: string | number }> {
    const list: Array<{ label: string; value: string | number }> = [];
    const ent = item.entity || {};

    if (item.type === 'container') {
        const childContainers =
            ent.containers_count ??
            ent.children_count ??
            ent.children?.length ??
            ent.containers?.length;
        if (childContainers !== undefined && childContainers > 0) {
            list.push({
                label: __('stickers.qr_child_containers'),
                value: childContainers,
            });
        }
        const items = ent.items_count ?? ent.items?.length;
        if (items !== undefined) {
            list.push({ label: __('stickers.qr_child_items'), value: items });
        }
        if (ent.container_type) {
            const typeName = resolveSafeString(ent.container_type);
            if (typeName) {
                list.push({
                    label: __('container.type'),
                    value: typeName.toUpperCase(),
                });
            }
        }
    } else if (item.type === 'equipment') {
        const shelves = ent.shelfs_count ?? ent.shelfs?.length;
        if (shelves !== undefined) {
            list.push({
                label: __('stickers.qr_child_shelves'),
                value: shelves,
            });
        }
        const containers =
            ent.total_containers_count ??
            ent.containers_count ??
            ent.containers?.length;
        if (containers !== undefined) {
            list.push({
                label: __('stickers.qr_child_containers'),
                value: containers,
            });
        }
        const items =
            ent.total_items_count ?? ent.items_count ?? ent.items?.length;
        if (items !== undefined) {
            list.push({ label: __('stickers.qr_child_items'), value: items });
        }
        if (ent.dimension) {
            list.push({
                label: __('measurements.dimensions'),
                value: `${ent.dimension.width}x${ent.dimension.height} ${extractShortUnit(ent.dimension.unit)}`.trim(),
            });
        }
    } else if (item.type === 'item') {
        const qty = ent.total_quantity ?? ent.quantity ?? ent.current_quantity;
        if (qty !== undefined && qty !== null) {
            const unit = extractShortUnit(
                ent.unit_of_measurement || ent.unitOfMeasurement,
            );
            list.push({
                label: __('stickers.qr_stock'),
                value: `${qty} ${unit}`.trim(),
            });
        }
        if (ent.serial_number) {
            list.push({
                label: __('item.serial_number'),
                value: ent.serial_number,
            });
        }
        if (showEan && ent.ean) {
            list.push({ label: __('stickers.ean'), value: ent.ean });
        }
        if (ent.batch_number) {
            list.push({
                label: __('item.batch_number'),
                value: ent.batch_number,
            });
        }
    } else if (item.type === 'serial_number') {
        if (ent.status) {
            const statusKey = `item.serial_status.${ent.status}`;
            const statusLabel = __(statusKey);
            list.push({
                label: __('stickers.status'),
                value:
                    statusLabel && statusLabel !== statusKey
                        ? statusLabel
                        : ent.status,
            });
        }
        if (ent.item) {
            const itemName = ent.item.translated_name || ent.item.name;
            if (itemName && itemName !== item.title) {
                list.push({
                    label: __('stickers.entity_item'),
                    value: itemName,
                });
            }
        }
        const extraAttrs = ent.extra?.custom_attributes || ent.attributes;
        if (extraAttrs && typeof extraAttrs === 'object') {
            for (const [key, val] of Object.entries(extraAttrs)) {
                if (
                    val !== null &&
                    val !== undefined &&
                    val !== '' &&
                    list.length < 5
                ) {
                    list.push({ label: key, value: resolveSafeString(val) });
                }
            }
        }
    } else if (item.type === 'shelf') {
        const containers = ent.containers_count ?? ent.containers?.length;
        if (containers !== undefined) {
            list.push({
                label: __('stickers.qr_child_containers'),
                value: containers,
            });
        }
        const items = ent.items_count ?? ent.items?.length;
        if (items !== undefined) {
            list.push({ label: __('stickers.qr_child_items'), value: items });
        }
        if (ent.dimension) {
            list.push({
                label: __('measurements.dimensions'),
                value: `${ent.dimension.width}x${ent.dimension.depth} ${extractShortUnit(ent.dimension.unit)}`.trim(),
            });
        }
    } else if (item.type === 'room') {
        const containers = ent.containers_count ?? ent.containers?.length;
        if (containers !== undefined) {
            list.push({
                label: __('stickers.qr_child_containers'),
                value: containers,
            });
        }
        const items = ent.items_count ?? ent.items?.length;
        if (items !== undefined) {
            list.push({ label: __('stickers.qr_child_items'), value: items });
        }
        if (ent.dimension) {
            const d = ent.dimension;
            const text =
                `${d.width ?? ''}x${d.depth ?? d.length ?? ''} ${extractShortUnit(d.unit)}`.trim();
            list.push({ label: __('measurements.dimensions'), value: text });
        } else if (ent.room_size) {
            list.push({
                label: __('measurements.dimensions'),
                value: ent.room_size,
            });
        }
    } else if (item.type === 'floor') {
        const rooms = ent.rooms_count ?? ent.rooms?.length;
        if (rooms !== undefined) {
            list.push({ label: __('stickers.entity_room'), value: rooms });
        }
        const containers = ent.total_containers_count ?? ent.containers_count;
        if (containers !== undefined) {
            list.push({
                label: __('stickers.qr_child_containers'),
                value: containers,
            });
        }
        const items = ent.total_items_count ?? ent.items_count;
        if (items !== undefined) {
            list.push({ label: __('stickers.qr_child_items'), value: items });
        }
    } else if (item.type === 'location') {
        const floors = ent.floors_count ?? ent.floors?.length;
        if (floors !== undefined) {
            list.push({ label: __('stickers.entity_floor'), value: floors });
        }
        const rooms = ent.total_rooms_count ?? ent.rooms_count;
        if (rooms !== undefined) {
            list.push({ label: __('stickers.entity_room'), value: rooms });
        }
        const containers = ent.total_containers_count ?? ent.containers_count;
        if (containers !== undefined) {
            list.push({
                label: __('stickers.qr_child_containers'),
                value: containers,
            });
        }
        const items = ent.total_items_count ?? ent.items_count;
        if (items !== undefined) {
            list.push({ label: __('stickers.qr_child_items'), value: items });
        }
    }

    return list;
}

export function resolveDisplayCode(
    item: PrintableEntity,
    showEan: boolean,
): string {
    const ent = item.entity || {};
    if (item.type === 'item') {
        if (ent.serial_number) return ent.serial_number;
        if (showEan && ent.ean) return ent.ean;
        return item.code || `#${ent.id ?? item.id}`;
    }
    if (item.type === 'serial_number') {
        return item.code || ent.serial_number || String(ent.id ?? item.id);
    }
    if (item.type === 'container') {
        return item.code || ent.code || '';
    }
    return item.code;
}

export function getStickerHeadlines(
    item: PrintableEntity | null,
    showEan: boolean,
): { primary: string; secondary?: string; isRoom: boolean } {
    if (!item) {
        return { primary: '', secondary: undefined, isRoom: false };
    }
    const ent = item.entity || {};
    if (item.type === 'room') {
        const title =
            ent.translated_friendly_name ||
            ent.friendly_name ||
            item.title ||
            __('stickers.entity_room');
        let roomNumberText = '';
        if (
            ent.room_number !== null &&
            ent.room_number !== undefined &&
            ent.room_number !== ''
        ) {
            roomNumberText = __('stickers.room_number', {
                number: ent.room_number,
            });
        } else if (
            item.code &&
            item.code !== ent.url &&
            item.code !== item.url &&
            item.code !== title
        ) {
            roomNumberText = item.code;
        }

        if (roomNumberText === title) {
            roomNumberText = '';
        }

        return {
            primary: title,
            secondary: roomNumberText || undefined,
            isRoom: true,
        };
    }

    if (item.type === 'serial_number') {
        const displayCode = resolveDisplayCode(item, showEan).toUpperCase();
        const rawTitle = (
            item.title ||
            ent.item?.translated_name ||
            ent.item?.name ||
            ent.serial_number ||
            ''
        ).trim();
        const secondary =
            rawTitle && rawTitle.toLowerCase() !== displayCode.toLowerCase()
                ? rawTitle
                : undefined;

        return {
            primary: displayCode,
            secondary,
            isRoom: false,
        };
    }

    if (item.type === 'item') {
        const displayCode = resolveDisplayCode(item, showEan).toUpperCase();
        const rawTitle = (ent.translated_name || item.title || '').trim();
        const secondary =
            rawTitle && rawTitle.toLowerCase() !== displayCode.toLowerCase()
                ? rawTitle
                : undefined;

        return {
            primary: displayCode,
            secondary,
            isRoom: false,
        };
    }

    if (item.type === 'container') {
        const code = (item.code || ent.code || '').trim();
        const rawTitle = (
            ent.translated_name ||
            ent.friendly_name ||
            item.title ||
            ''
        ).trim();

        const escapedCode = code.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        const cleanFriendlyName = rawTitle
            .replace(new RegExp(`\\s*\\(${escapedCode}\\)$`, 'i'), '')
            .trim();
        const hasDistinctFriendlyName = Boolean(
            cleanFriendlyName &&
            cleanFriendlyName.toLowerCase() !== code.toLowerCase(),
        );

        if (hasDistinctFriendlyName) {
            return {
                primary: cleanFriendlyName,
                secondary: code,
                isRoom: true,
            };
        }

        return {
            primary: code.toUpperCase(),
            secondary: undefined,
            isRoom: false,
        };
    }

    const primaryCode = resolveDisplayCode(item, showEan).toUpperCase();
    const rawSecondary = (item.title || '').trim();
    const secondary =
        rawSecondary && rawSecondary.toLowerCase() !== primaryCode.toLowerCase()
            ? rawSecondary
            : undefined;

    return {
        primary: primaryCode,
        secondary,
        isRoom: false,
    };
}

export function extractItems(rawItems: any[]): DetailedContainedItem[] {
    if (!Array.isArray(rawItems) || rawItems.length === 0) return [];
    return rawItems.map((i) => {
        const qty = i.pivot?.quantity ?? i.quantity ?? 1;
        const unit = extractShortUnit(
            i.unit_of_measurement || i.unitOfMeasurement,
        );

        // Resolve serial number from all possible backend & model structures
        const serialNumber =
            i.serial_number ||
            i.serialNumbers?.[0]?.serial_number ||
            i.serial_numbers?.[0]?.serial_number ||
            i.pivot?.serialNumber?.serial_number ||
            i.pivot?.serial_number ||
            i.extra?.serial_number ||
            (typeof i.code === 'string' &&
            !i.code.startsWith('#') &&
            i.code !== String(i.ean)
                ? i.code
                : '') ||
            '';

        const code =
            serialNumber || i.code || i.sku || (i.id ? `#${i.id}` : '');
        const ean = i.ean ? String(i.ean) : '';
        const type = i.item_type?.value || i.item_type || i.type || 'common';
        const image =
            i.image ||
            i.item?.image ||
            i.image_url ||
            i.item?.image_url ||
            null;
        return {
            id: i.id,
            name: i.translated_name || i.name || '',
            code,
            serial_number: serialNumber || undefined,
            ean,
            quantity: qty,
            unit,
            type,
            image,
        };
    });
}

/**
 * Calculate the total quantity across all contained items, grouped by short unit of measurement.
 * Example outputs: "29 шт", "15 шт, 2 м", "10"
 */
export function calculateTotalQuantity(
    items?: DetailedContainedItem[],
): string {
    if (!items || items.length === 0) return '0';

    const unitSums = new Map<string, number>();

    for (const item of items) {
        const rawQty =
            item.quantity !== undefined &&
            item.quantity !== null &&
            item.quantity !== ''
                ? parseFloat(String(item.quantity))
                : 1;
        const qty = isNaN(rawQty) ? 1 : rawQty;
        const unit = extractShortUnit(item.unit);
        unitSums.set(unit, (unitSums.get(unit) || 0) + qty);
    }

    const parts: string[] = [];
    for (const [unit, sum] of unitSums.entries()) {
        const formattedSum = Number.isInteger(sum)
            ? String(sum)
            : sum.toFixed(4).replace(/\.?0+$/, '');
        if (unit) {
            parts.push(`${formattedSum} ${unit}`);
        } else {
            parts.push(formattedSum);
        }
    }

    return parts.length > 0 ? parts.join(', ') : '0';
}

function mapContainer(
    c: any,
    itemsCountFallback?: number,
): DetailedChildContainer {
    const rawName = (
        c.translated_name ||
        c.friendly_name ||
        c.translated_friendly_name ||
        ''
    ).trim();
    const cleanName = c.code
        ? rawName
              .replace(
                  new RegExp(
                      `\\s*\\(${String(c.code).replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}\\)$`,
                      'i',
                  ),
                  '',
              )
              .trim()
        : rawName;

    return {
        id: c.id,
        code: c.code,
        name: cleanName || c.friendly_name || '',
        type:
            typeof c.container_type === 'object'
                ? c.container_type?.name || 'box'
                : c.container_type || 'box',
        itemsCount: c.total_items_count ?? c.items_count ?? itemsCountFallback,
        items: extractItems(c.items),
        image: c.image || c.image_header || null,
    };
}

function itemsLength(c: any): number | undefined {
    return Array.isArray(c.items) ? c.items.length : undefined;
}

export function getDetailedContents(
    item: PrintableEntity,
): DetailedContents | null {
    if (item.type === 'room') {
        return null;
    }
    const ent = item.entity || {};
    const containers: DetailedChildContainer[] = [];

    // 1. Child containers / shelves
    if (item.type === 'container') {
        const rawChildren = Array.isArray(ent.children)
            ? ent.children
            : Array.isArray(ent.containers)
              ? ent.containers
              : [];
        for (const c of rawChildren) {
            containers.push(mapContainer(c, itemsLength(c)));
        }
    } else if (item.type === 'equipment') {
        const seenContainerIds = new Set<string | number>();

        const addContainer = (c: any): void => {
            if (!seenContainerIds.has(c.id)) {
                seenContainerIds.add(c.id);
                containers.push(mapContainer(c, itemsLength(c)));
            }
        };

        // 1. Direct containers attached to equipment
        for (const c of Array.isArray(ent.containers) ? ent.containers : []) {
            addContainer(c);
        }

        // 2. Containers placed on shelves
        for (const s of Array.isArray(ent.shelfs) ? ent.shelfs : []) {
            for (const c of Array.isArray(s.containers) ? s.containers : []) {
                addContainer(c);
            }
        }

        // 3. Fallback: If equipment has NO containers anywhere, but has shelves with items
        if (
            containers.length === 0 &&
            Array.isArray(ent.shelfs) &&
            ent.shelfs.length > 0
        ) {
            for (const s of ent.shelfs) {
                const sItems = extractItems(s.items);
                const sItemsCount = s.items_count ?? sItems.length;
                if (sItemsCount > 0) {
                    containers.push({
                        id: s.id,
                        code: `Shelf #${s.order_position}`,
                        name: s.section ? `Sec: ${s.section}` : '',
                        type: 'shelf',
                        itemsCount: sItemsCount,
                        items: sItems,
                    });
                }
            }
        }
    } else if (item.type === 'shelf') {
        for (const c of Array.isArray(ent.containers) ? ent.containers : []) {
            containers.push(mapContainer(c));
        }
    } else if (item.type === 'floor') {
        const rawRooms = Array.isArray(ent.rooms) ? ent.rooms : [];
        for (const r of rawRooms) {
            containers.push({
                id: r.id,
                code: r.room_number ? `RM-${r.room_number}` : String(r.id),
                name:
                    r.friendly_name ||
                    (r.room_number ? `Room ${r.room_number}` : ''),
                type: 'door-closed',
                itemsCount: r.total_items_count ?? r.items_count,
                items: extractItems(r.items),
            });
        }
    } else if (item.type === 'location') {
        const rawFloors = Array.isArray(ent.floors) ? ent.floors : [];
        for (const f of rawFloors) {
            containers.push({
                id: f.id,
                code: `FL-${f.floor_number}`,
                name: `Floor ${f.floor_number}`,
                type: 'layers',
                itemsCount: f.total_items_count ?? f.items_count,
                items: extractItems(f.items),
            });
        }
    }

    // 2. Direct Contained Items
    const items = extractItems(ent.items);

    if (item.type === 'equipment') {
        // Collect items stored directly on shelves (not inside containers)
        if (Array.isArray(ent.shelfs)) {
            for (const s of ent.shelfs) {
                if (Array.isArray(s.items) && s.items.length > 0) {
                    for (const itemObj of extractItems(s.items)) {
                        if (
                            !items.some(
                                (existing) => existing.id === itemObj.id,
                            )
                        ) {
                            items.push(itemObj);
                        }
                    }
                }
            }
        }
    }

    const totalContainersCount =
        ent.total_containers_count !== undefined &&
        ent.total_containers_count > 0
            ? ent.total_containers_count
            : containers.length ||
              ent.containers_count ||
              ent.children_count ||
              0;
    const totalItemsCount =
        containers.length > 0
            ? items.length || ent.items_count || 0
            : ent.total_items_count !== undefined && ent.total_items_count > 0
              ? ent.total_items_count
              : items.length || ent.items_count || 0;

    if (containers.length === 0 && items.length === 0) {
        return null;
    }

    return {
        containers,
        totalContainersCount,
        items,
        totalItemsCount,
    };
}

export function resolveLocation(item: PrintableEntity): string | null {
    const ent = item.entity || {};

    if (item.type === 'serial_number' || ent.serial_number) {
        const loc = ent.location;
        if (loc) {
            const locName =
                loc.translated_friendly_name ||
                loc.friendly_name ||
                loc.translated_name ||
                loc.name ||
                loc.code;
            if (locName) return locName;
        }
    }

    if (item.parentInfo) return item.parentInfo;

    if (ent.shelf?.equipment) {
        return `${ent.shelf.equipment.friendly_name || ent.shelf.equipment.code} › Shelf #${ent.shelf.order_position}`;
    }
    if (ent.parentContainer) {
        return `Container: ${ent.parentContainer.friendly_name || ent.parentContainer.code}`;
    }
    if (ent.room) {
        return (
            ent.room.friendly_name ||
            (ent.stickers.room_number
                ? `Room ${ent.stickers.room_number}`
                : ent.room.url)
        );
    }
    if (ent.floor) {
        return `Floor ${ent.floor.floor_number}`;
    }
    if (ent.location) {
        return ent.location.name;
    }
    if (ent.warehouse) {
        return ent.warehouse.name;
    }
    if (ent.storage_containers && ent.storage_containers.length > 0) {
        return `In ${ent.storage_containers
            .map((c: any) => c.code)
            .slice(0, 2)
            .join(', ')}`;
    }
    return null;
}
