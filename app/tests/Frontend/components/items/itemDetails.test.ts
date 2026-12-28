import { expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import ItemDetails from '@/components/items/ItemDetails.vue';
import type { ItemRow } from '@/types/items';

vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));
vi.mock('@inertiajs/vue3', () => ({
    Link: {
        props: ['href'],
        setup:
            (props: { href: string }, { slots }: any) =>
            () =>
                h('a', { href: props.href }, slots.default?.()),
    },
}));
vi.mock('@/components/CountryFlag.vue', () => ({
    default: {
        props: ['code'],
        setup: (props: { code: string }) => () =>
            h('span', { 'data-flag': props.code }),
    },
}));
vi.mock('@/components/items/ItemPlacement.vue', () => ({
    default: { render: () => h('div', 'Room placement panel') },
}));
vi.mock('@/components/items/ItemSerials.vue', () => ({
    default: { render: () => h('div', 'Serial numbers panel') },
}));
vi.mock('@/components/items/ItemGallery.vue', () => ({
    default: { render: () => h('div', 'Gallery panel') },
}));
vi.mock('@/components/items/ItemVariantGroupPanel.vue', () => ({
    default: { render: () => h('div', 'Variant group panel') },
}));
vi.mock('@/components/items/ItemBundlePanel.vue', () => ({
    default: { render: () => h('div', 'Bundle panel') },
}));

const record: ItemRow = {
    id: 10,
    name: 'Tool',
    description: 'Item description',
    icon: 'package',
    image: null,
    imageHeader: null,
    ean: null,
    quantity: '1.2500',
    bundleMode: null,
    variantGroupId: null,
    unit: 'kg',
    brand: 'Acme',
    brandAvatar: { image: '/brand-logo', icon: 'award', color: null },
    itemType: 'Standard',
    country: 'Ukraine',
    countryFlag: 'UA',
    categoryNames: ['Tools', 'Hardware'],
    tagNames: [],
    dimension: { width: '20', height: null, length: null, unit: 'mm' },
    expiresAt: null,
    batchNumber: null,
    href: '/item',
    attributes: [
        { code: 'enabled', name: 'Enabled', icon: 'check', value: true },
        { code: 'disabled', name: 'Disabled', icon: 'x', value: false },
        {
            code: 'material',
            name: 'Material',
            icon: 'layers',
            value: 'copper',
            displayValue: 'Мідь',
        },
        { code: 'list', name: 'List', icon: 'list', value: ['A', 'B'] },
        { code: 'object', name: 'Object', icon: 'box', value: { x: 3, y: 4 } },
    ],
};

type Props = InstanceType<typeof ItemDetails>['$props'];
const base: Props = {
    record,
    organization: { id: 1, name: 'Org' },
    bundle: null,
    canManageBundleSerials: false,
    bundleInstanceOptions: [],
    variantGroup: null,
    canManageVariants: false,
    variantGroups: [],
    variantAxes: [],
    rooms: [],
    containers: [
        {
            id: 1,
            placementId: 7,
            name: 'Box A',
            quantity: '1.25',
            href: '/container/box/a',
        },
    ],
    serials: null,
    canViewRooms: true,
    canViewSerialNumbers: true,
    canPlace: false,
    serialized: false,
    allowsFractionalQuantity: true,
    roomOptions: [],
    serialOptions: [],
    canAddSerial: false,
    canRemoveSerial: false,
    gallery: [],
    galleryLimit: 12,
    canEdit: false,
    logoCopy: { choose: 'Choose', remove: 'Remove', invalid: 'Invalid' },
    active: 'overview',
    canAddInformation: false,
    canAddAttribute: false,
};

const render = (overrides: Partial<Props> = {}) =>
    renderToString(
        createSSRApp({
            render: () => h(ItemDetails, { ...base, ...overrides }),
        }),
    );

it('keeps basic and custom information together with decorated values, omitting empty fields', async () => {
    const html = await render({
        canAddInformation: true,
        canAddAttribute: true,
    });
    for (const value of [
        'item.information',
        '1.2500 kg',
        'src="/brand-logo"',
        'data-flag="UA"',
        'Tools, Hardware',
        'Item description',
        'measurements.dimensions',
        'item.attributes',
        'item.yes',
        'item.no',
        'Мідь',
        'A, B',
        'x: 3 · y: 4',
        'item.add_information',
        'item.add_attribute',
    ]) {
        expect(html).toContain(value);
    }
    expect(html).not.toContain('item.ean');
    expect(html).not.toContain('item.tags');
    expect(html).not.toContain('container.title');
    const empty = await render({ record: { ...record, attributes: [] } });
    expect(empty).not.toContain('item.attributes');
    expect(empty).not.toContain('item.add_information');
    expect(empty).not.toContain('item.add_attribute');
});

it('renders only the selected container section and keeps the original placement links and quantity formatting', async () => {
    const html = await render({ active: 'containers' });
    expect(html).toContain('container.title');
    expect(html).toContain('href="/container/box/a"');
    expect(html).toContain('Box A');
    expect(html).toContain(
        Number('1.25').toLocaleString(undefined, { maximumFractionDigits: 4 }),
    );
    expect(html).not.toContain('item.information');
    expect(html).not.toContain('item.attributes');
    expect(
        await render({ active: 'containers', containers: [] }),
    ).not.toContain('container.title');
});

it('continues to guard room and serial panels by permissions and bundle type', async () => {
    expect(await render({ active: 'rooms' })).toContain('Room placement panel');
    expect(
        await render({ active: 'rooms', canViewRooms: false }),
    ).not.toContain('Room placement panel');
    expect(await render({ active: 'serials' })).toContain(
        'Serial numbers panel',
    );
    expect(
        await render({ active: 'serials', canViewSerialNumbers: false }),
    ).not.toContain('Serial numbers panel');
    const virtual = { ...record, bundleMode: 'virtual' as const };
    expect(await render({ active: 'rooms', record: virtual })).not.toContain(
        'Room placement panel',
    );
    expect(await render({ active: 'serials', record: virtual })).not.toContain(
        'Serial numbers panel',
    );
    expect(await render({ active: 'variants' })).not.toContain(
        'Variant group panel',
    );
    expect(
        await render({ active: 'variants', canManageVariants: true }),
    ).toContain('Variant group panel');
});

it('keeps zero quantities and decorated custom attributes while guarding each information action independently', async () => {
    const html = await render({
        canAddInformation: false,
        canAddAttribute: true,
        record: {
            ...record,
            quantity: '0',
            unit: null,
            brand: null,
            country: null,
            attributes: [
                { code: 'zero', name: 'Zero value', icon: 'hash', value: 0 },
                {
                    code: 'flag',
                    name: 'Origin',
                    icon: 'globe',
                    value: 'UA',
                    displayValue: 'Україна',
                    flag: 'UA',
                },
                {
                    code: 'platform',
                    name: 'Platform',
                    icon: 'layers',
                    value: 'console',
                    displayOptions: [
                        {
                            value: 'console',
                            label: 'Console',
                            icon: 'gamepad-2',
                            color: '#123456',
                            foregroundColor: '#abcdef',
                        },
                    ],
                },
            ],
        },
    });
    expect(html).toContain('item.quantity');
    expect(html).toContain('>0</span>');
    expect(html).toContain('Zero value');
    expect(html).toContain('data-flag="UA"');
    expect(html).toContain('Україна');
    expect(html).toContain('background-color:#123456;color:#abcdef');
    expect(html).toContain('Console');
    expect(html).not.toContain('item.brand');
    expect(html).not.toContain('item.country');
    expect(html).not.toContain('item.add_information');
    expect(html).toContain('item.add_attribute');
});
