import { expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import ContainerDraftLine from '@/components/containers/ContainerDraftLine.vue';
import type { DraftLine, DraftRow } from '@/types/containers';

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
const row: DraftRow = {
    id: 12,
    name: 'Device',
    available: '2',
    fractional: false,
    serialized: false,
    tracked: false,
    eligible: true,
    choices: [],
    unit: 'pc',
    card: {
        id: 12,
        name: 'Device',
        description: null,
        icon: 'package',
        image: '/items/12/images/image',
        imageHeader: null,
        ean: null,
        quantity: '3',
        bundleMode: null,
        variantGroupId: null,
        unit: 'pc',
        brand: 'Acme',
        brandAvatar: { icon: 'award', color: '#445566', image: null },
        itemType: 'Serial',
        href: '/items/12',
    },
};
const render = (value: DraftRow, line: DraftLine) => {
    const app = createSSRApp({
        render: () =>
            h(ContainerDraftLine, {
                row: value,
                busy: false,
                modelValue: line,
            }),
    });
    app.directive('focus', {});
    return renderToString(app);
};
it('shows the catalogue card photo, brand, item detail link and specific storage restriction', async () => {
    const html = await render(
        {
            ...row,
            eligible: false,
            blockedReason: 'container.unplaceable_nonphysical',
        },
        { item_id: 12, quantity: '1', serial_ids: [], bundle_instance_ids: [] },
    );
    expect(html).toContain('src="/items/12/images/image"');
    expect(html).toContain('href="/items/12"');
    expect(html).toContain('Acme');
    expect(html).toContain('container.unplaceable_nonphysical');
    expect(html).not.toContain('id="container-draft-12"');
});
it('renders serial identity selection rather than a manually entered quantity', async () => {
    const html = await render(
        {
            ...row,
            serialized: true,
            choices: [
                { id: 42, label: 'S-42' },
                { id: 43, label: 'S-43' },
            ],
        },
        {
            item_id: 12,
            quantity: '1',
            serial_ids: [42],
            bundle_instance_ids: [],
        },
    );
    expect(html).toContain('container.serials');
    expect(html).toContain('S-42');
    expect(html).toContain('container.selected_serial_count');
    expect(html).not.toContain('container.quantity');
});

it('renders tracked bundle choices using their identity and count, not the manual quantity field', async () => {
    const html = await render(
        { ...row, tracked: true, choices: [{ id: 81, label: '#81' }] },
        {
            item_id: 12,
            quantity: '1',
            serial_ids: [],
            bundle_instance_ids: [81],
        },
    );
    expect(html).toContain('container.instances');
    expect(html).toContain('#81');
    expect(html).toContain('container.selected_instance_count');
    expect(html).not.toContain('container.quantity');
});

it('renders quantity errors and the missing-item fallback without editable fields', async () => {
    const line = {
        item_id: 12,
        quantity: '0.3',
        serial_ids: [],
        bundle_instance_ids: [],
    };
    const html = await render(row, line);
    expect(html).toContain('container.quantity');
    expect(html).toContain('item.whole_quantity');
    expect(html).toContain('inputmode="numeric"');
    const fractional = await render({ ...row, fractional: true }, line);
    expect(fractional).toContain('inputmode="decimal"');
    expect(fractional).not.toContain('item.whole_quantity');
    const missing = await render(
        { ...row, card: null, name: 'Unavailable', eligible: false },
        line,
    );
    expect(missing).toContain('Unavailable');
    expect(missing).toContain('container.deselect_item');
    expect(missing).not.toContain('container.quantity');
});
