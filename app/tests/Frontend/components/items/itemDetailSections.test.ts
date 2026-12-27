import { expect, it } from 'vite-plus/test';
import { itemDetailNavigation } from '@/components/items/itemDetailSections';

const t = (key: string) => key;
const base = {
    record: { href: '/items/1/2', bundleMode: null, quantity: '0' },
    gallery: [],
    canEdit: false,
    canViewRooms: false,
    canPlace: false,
    rooms: [],
    canViewSerialNumbers: false,
    canAddSerial: false,
    serials: null,
    variantGroup: null,
    canManageVariants: false,
    bundle: null,
} satisfies Parameters<typeof itemDetailNavigation>[0];

it('hides empty sections by default and exposes authorized creation actions', () => {
    const props = {
        ...base,
        canEdit: true,
        canViewRooms: true,
        canPlace: true,
        canViewSerialNumbers: true,
        canAddSerial: true,
        canManageVariants: true,
    };
    const result = itemDetailNavigation(props, t, base.record.href);
    expect(result.entries.map(({ key }) => key)).toEqual(['overview']);
    expect(result.entries[0]?.label).toBe('item.information');
    expect(result.actions.map(({ key }) => key)).toEqual([
        'gallery',
        'rooms',
        'serials',
        'variants',
    ]);
    expect(result.actions[0]?.href).toBe('/items/1/2?section=gallery');
    const creating = itemDetailNavigation(
        props,
        t,
        '/items/1/2?section=gallery',
    );
    expect(creating.entries.map(({ key }) => key)).toEqual([
        'overview',
        'gallery',
    ]);
    expect(creating.active).toBe('gallery');
    expect(creating.entries[1]?.count).toBeUndefined();
    expect(creating.actions.map(({ key }) => key)).not.toContain('gallery');
    expect(
        itemDetailNavigation(base, t, '/items/1/2?section=gallery').active,
    ).toBe('overview');
    expect(
        itemDetailNavigation(base, t, '/items/1/2?section=attributes').active,
    ).toBe('overview');
    expect(itemDetailNavigation(base, t, base.record.href).actions).toEqual([]);
});

it('shows existing data for read-only users and retains serial pagination', () => {
    const result = itemDetailNavigation(
        {
            ...base,
            gallery: [{ key: 'photo', url: '/photo' }],
            canViewSerialNumbers: true,
            serials: {
                data: [],
                total: 3,
                current_page: 2,
                last_page: 2,
                prev_page_url: null,
                next_page_url: null,
            },
        },
        t,
        '/items/1/2?serial_page=2',
    );
    expect(result.entries.map(({ key }) => key)).toEqual([
        'overview',
        'gallery',
        'serials',
    ]);
    expect(result.entries[2]?.count).toBe(3);
    expect(result.active).toBe('serials');
    expect(result.actions).toEqual([]);
});

it('omits unavailable placement and serial sections for virtual kits but allows configuring the recipe', () => {
    const props = {
        ...base,
        record: { ...base.record, bundleMode: 'virtual' as const },
        canEdit: true,
        canViewRooms: true,
        canPlace: true,
        canViewSerialNumbers: true,
        canAddSerial: true,
        bundle: {
            mode: 'virtual' as const,
            components: [],
            available: 0,
            assemble_limit: 0,
            disassemble_limit: 0,
            tracked: false,
            instances: [],
            has_more_instances: false,
        },
    };
    const result = itemDetailNavigation(props, t, base.record.href);
    expect(result.entries.map(({ key }) => key)).toEqual(['overview']);
    expect(result.actions.map(({ key }) => key)).toEqual(['gallery', 'bundle']);
    expect(
        itemDetailNavigation(props, t, '/items/1/2?section=bundle').active,
    ).toBe('bundle');
});
