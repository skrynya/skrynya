import { expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import ItemCard from '@/components/items/ItemCard.vue';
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

const item: ItemRow = {
    id: 10,
    name: 'Tool',
    description: 'Details',
    icon: 'package',
    image: null,
    imageHeader: null,
    ean: null,
    quantity: '1',
    bundleMode: null,
    variantGroupId: null,
    unit: null,
    brand: 'Acme',
    itemType: null,
    country: null,
    categoryNames: [],
    tagNames: [],
    dimension: null,
    expiresAt: null,
    batchNumber: null,
    href: '/item',
    attributes: [],
};
const render = (row: ItemRow) =>
    renderToString(
        createSSRApp({
            render: () =>
                h(ItemCard, { row, editable: false, deletable: false }),
        }),
    );

it('renders a colored brand icon or the actual logo without hiding the name', async () => {
    const icon = await render({
        ...item,
        brandAvatar: { icon: 'award', color: '#445566', image: null },
    });
    expect(icon).toContain('style="color:#445566;"');
    expect(icon).toContain('bg-transparent');
    expect(icon).toContain('Acme');
    const logo = await render({
        ...item,
        brandAvatar: { icon: 'award', color: '#445566', image: '/brands/logo' },
    });
    expect(logo).toContain('src="/brands/logo"');
    expect(logo).toContain('Acme');
    const empty = await render({ ...item, brand: null, brandAvatar: null });
    expect(empty).toContain('Details');
    expect(empty).not.toContain('Acme');
});

it('places an independent accessible selection button on the card, including digital items', async () => {
    const html = await renderToString(
        createSSRApp({
            render: () =>
                h(ItemCard, {
                    row: { ...item, itemType: 'Digital' },
                    editable: false,
                    deletable: false,
                    selectable: true,
                    selected: true,
                }),
        }),
    );
    expect(html).toContain('role="checkbox"');
    expect(html).toContain('aria-checked="true"');
    expect(html).toContain('absolute top-2 left-2');
    expect(html).toContain('href="/item"');
    const readonly = await render(item);
    expect(readonly).not.toContain('role="checkbox"');
});

it('uses the primary photo before the cover, preserves aspect ratio, and falls back to the item icon', async () => {
    const both = await render({
        ...item,
        image: '/photo.webp',
        imageHeader: '/header.webp',
    });
    expect(both).toContain('src="/photo.webp"');
    expect(both).not.toContain('src="/header.webp"');
    expect(both).toContain('object-contain');
    const cover = await render({ ...item, imageHeader: '/header.webp' });
    expect(cover).toContain('src="/header.webp"');
    const fallback = await render({ ...item, brand: null, icon: 'package' });
    expect(fallback).toContain('lucide-package');
});

it('retains variant, bundle, type, GTIN and placement badges with custom action and footer slots', async () => {
    const html = await renderToString(
        createSSRApp({
            render: () =>
                h(
                    ItemCard,
                    {
                        row: {
                            ...item,
                            variantGroupId: 7,
                            bundleMode: 'physical',
                            itemType: 'Kit',
                            ean: '4006381333931',
                            quantity: '1.2500',
                            unit: 'kg',
                        },
                        editable: true,
                        deletable: true,
                        quantityLabel: 'container.placed_quantity',
                    },
                    {
                        actions: () => h('button', 'Custom placement action'),
                        footer: () => h('span', 'Custom placement footer'),
                    },
                ),
        }),
    );
    expect(html).toContain('item.variant');
    expect(html).toContain('item.bundle_physical');
    expect(html).toContain('Kit');
    expect(html).toContain('4006381333931');
    expect(html).toContain('container.placed_quantity');
    expect(html).toContain(
        Number('1.2500').toLocaleString(undefined, {
            maximumFractionDigits: 4,
        }),
    );
    expect(html).toContain('kg');
    expect(html).toContain('Custom placement action');
    expect(html).toContain('Custom placement footer');
    expect(html).not.toContain('common_ui.more_actions');
});
