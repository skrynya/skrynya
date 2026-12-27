import { expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import ItemBundlePanel from '@/components/items/ItemBundlePanel.vue';
import type { BundleDetail, ItemRow } from '@/types/items';

vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));
vi.mock('@/components/items/ItemBundleRecipeDialog.vue', () => ({
    default: { render: () => null },
}));
vi.mock('@/components/items/ItemBundleMovementDialog.vue', () => ({
    default: { render: () => null },
}));

const row: ItemRow = {
    id: 10,
    name: 'Bundle',
    description: null,
    icon: 'boxes',
    image: null,
    imageHeader: null,
    ean: null,
    quantity: '2',
    bundleMode: 'physical',
    variantGroupId: null,
    unit: null,
    brand: null,
    itemType: null,
    country: null,
    categoryNames: [],
    tagNames: [],
    dimension: null,
    expiresAt: null,
    batchNumber: null,
    href: '/bundle',
    attributes: [],
};
const bundle: BundleDetail = {
    mode: 'physical',
    tracked: true,
    has_more_instances: true,
    available: 2,
    assemble_limit: 1,
    disassemble_limit: 1,
    components: [
        {
            item_id: 1,
            name: 'Part A',
            quantity: '1',
            stock: '3',
            href: '/a',
            serialized: true,
        },
        {
            item_id: 2,
            name: 'Part B',
            quantity: '1',
            stock: '2',
            href: '/b',
            serialized: false,
        },
    ],
    instances: [
        {
            id: 4,
            placed: false,
            serials: [{ id: 13, item_id: 1, serial_number: 'SERIAL-UNIQUE' }],
        },
    ],
};

it('shows tracked instances once per bundle and suppresses unavailable operations', async () => {
    const render = (editable: boolean, canManageSerials: boolean) =>
        renderToString(
            createSSRApp({
                render: () =>
                    h(ItemBundlePanel, {
                        organization: { id: 9, name: 'Test' },
                        record: row,
                        bundle,
                        editable,
                        canManageSerials,
                    }),
            }),
        );
    const html = await render(true, true);
    expect(html.match(/SERIAL-UNIQUE/g)).toHaveLength(1);
    expect(html.match(/item\.bundle_instances/g)).toHaveLength(1);
    expect(html).toContain('item.bundle_assemble');
    expect(html).toContain('item.bundle_disassemble');
    expect(html).not.toContain('item.bundle_edit');
    expect(await render(true, false)).not.toContain('item.bundle_assemble');
    expect(await render(false, true)).not.toContain('item.bundle_disassemble');
});
