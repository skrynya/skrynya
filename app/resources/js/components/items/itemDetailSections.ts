import type { ItemDetailProps, ItemRow } from '@/types/items';
import type { NavigationEntry } from '@/types/ui';

type NavigationData = Pick<
    ItemDetailProps,
    | 'gallery'
    | 'canEdit'
    | 'canViewRooms'
    | 'canPlace'
    | 'rooms'
    | 'containers'
    | 'equipmentPlacements'
    | 'canViewSerialNumbers'
    | 'canAddSerial'
    | 'serials'
    | 'variantGroup'
    | 'canManageVariants'
    | 'bundle'
> & {
    record: Pick<ItemRow, 'href' | 'bundleMode' | 'quantity'>;
};

export function itemDetailNavigation(
    props: NavigationData,
    translate: (key: string) => string,
    url: string,
) {
    const params = new URL(url, 'http://localhost').searchParams;
    const requested =
        params.get('section') ??
        (params.has('serial_page') ? 'serials' : 'overview');
    const entries: NavigationEntry[] = [];
    const actions: NavigationEntry[] = [];
    const entry = (
        key: string,
        label: string,
        icon: string,
        count?: number,
    ): NavigationEntry => ({
        key,
        label: translate(label),
        icon,
        href:
            key === 'overview'
                ? props.record.href
                : props.record.href + '?section=' + key,
        ...(count ? { count } : {}),
    });
    const add = (
        key: string,
        label: string,
        icon: string,
        count: number,
        createLabel?: string,
    ) => {
        if (count > 0) {
            entries.push(entry(key, label, icon, count));
        } else if (createLabel) {
            // Empty sections never clutter normal navigation. Explicitly opening an
            // authorized creation section keeps the active destination visible.
            if (requested === key) entries.push(entry(key, label, icon));
            else actions.push(entry(key, createLabel, icon));
        }
    };
    entries.push(entry('overview', 'item.information', 'info'));
    add(
        'gallery',
        'item.gallery',
        'images',
        props.gallery.length,
        props.canEdit ? 'item.add_gallery' : undefined,
    );
    if (props.canViewRooms && props.record.bundleMode !== 'virtual')
        add(
            'rooms',
            'item.rooms',
            'fluent:conference-room-28-filled',
            props.rooms.length,
            props.canPlace ? 'item.place' : undefined,
        );
    if (props.containers?.length)
        add('containers', 'container.title', 'box', props.containers.length);
    if (props.equipmentPlacements?.length)
        add(
            'equipment',
            'equipment.title',
            'archive',
            props.equipmentPlacements.length,
        );
    if (props.canViewSerialNumbers && props.record.bundleMode === null)
        add(
            'serials',
            'item.serial_numbers',
            'hash',
            props.serials?.total ?? 0,
            props.canAddSerial ? 'item.add_serial' : undefined,
        );
    add(
        'variants',
        'item.variants',
        'layers',
        props.variantGroup?.variants.length ?? 0,
        props.canManageVariants ? 'item.configure_variants' : undefined,
    );
    if (props.bundle) {
        const canConfigure =
            props.canEdit &&
            (props.bundle.mode === 'virtual' ||
                Number(props.record.quantity) === 0);
        add(
            'bundle',
            'item.bundle_components',
            'boxes',
            props.bundle.components.length,
            canConfigure ? 'item.bundle_edit' : undefined,
        );
    }
    const active = entries.some(({ key }) => requested === key)
        ? requested
        : 'overview';
    return { entries, actions, active };
}
