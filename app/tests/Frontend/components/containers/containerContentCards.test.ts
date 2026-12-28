import { expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import ContainerContentCards from '@/components/containers/ContainerContentCards.vue';
import type { ContainerContentRow } from '@/types/containers';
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
const row: ContainerContentRow = {
    id: 1,
    placementId: 3,
    name: 'Nested tool',
    quantity: '2.0000',
    unit: 'pieces',
    image: '/item-photo.webp',
    imageHeader: null,
    icon: 'package',
    ean: null,
    description: null,
    bundleMode: null,
    variantGroupId: null,
    brand: null,
    itemType: null,
    href: '/item/1',
    canRemove: true,
    serialNumberId: 5,
    serialNumber: 'ABC-123',
    sourceContainer: {
        id: 2,
        name: 'Inner box',
        code: 'BOX-2',
        href: '/containers/1/2',
    },
};
const page = {
    data: [row],
    total: 1,
    current_page: 1,
    last_page: 1,
    prev_page_url: null,
    next_page_url: null,
};
it('reuses item cards, displays the source and local quantity, and prevents removal from the recursive view', async () => {
    const html = await renderToString(
        createSSRApp({
            render: () =>
                h(ContainerContentCards, {
                    page,
                    recursive: true,
                    busy: false,
                }),
        }),
    );
    expect(html).toContain('container.all_contents');
    expect(html).toContain('container.placed_quantity');
    expect(html).toContain('src="/item-photo.webp"');
    expect(html).toContain('object-contain');
    expect(html).toContain('href="/containers/1/2"');
    expect(html).toContain('Inner box');
    expect(html).toContain('ABC-123');
    expect(html).not.toContain('container.remove_placement');
    const direct = await renderToString(
        createSSRApp({
            render: () =>
                h(ContainerContentCards, {
                    page,
                    recursive: false,
                    busy: false,
                    addHref: '/items/1',
                }),
        }),
    );
    expect(direct).toContain('container.remove_placement');
    expect(direct).toContain('container.add_contents');
});
