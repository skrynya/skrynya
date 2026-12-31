import { expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import EquipmentShelfCard from '@/components/equipment/EquipmentShelfCard.vue';
import type { EquipmentContext, EquipmentShelf } from '@/types/equipment';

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
const shelf: EquipmentShelf = {
    id: 3,
    name: 'Shelf',
    order: 1,
    dimension: { width: null, height: null, depth: null },
    thickness: null,
    edit: {},
    objects: [],
};
const context = {
    organization: { id: 1, name: 'Org' },
    canEditShelf: false,
    canDeleteShelf: false,
} as EquipmentContext;

function render(
    counts: Pick<EquipmentShelf, 'itemsCount' | 'containersCount'>,
) {
    return renderToString(
        createSSRApp({
            render: () =>
                h(EquipmentShelfCard, {
                    shelf: { ...shelf, ...counts },
                    context,
                    equipmentId: 2,
                }),
        }),
    );
}
it('shows both direct counts, including zero, and links to the standalone shelf', async () => {
    const html = await render({ itemsCount: 7, containersCount: 0 });
    expect(html).toContain('equipment.shelf_items_count: 7');
    expect(html).toContain('equipment.shelf_containers_count: 0');
    expect(html).toContain('href="/equipments/1/2/shelves/3"');
});
it('omits unauthorized counts instead of implying there are no records', async () => {
    const html = await render({ itemsCount: null, containersCount: 2 });
    expect(html).not.toContain('equipment.shelf_items_count');
    expect(html).toContain('equipment.shelf_containers_count: 2');
});
