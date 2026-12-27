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
