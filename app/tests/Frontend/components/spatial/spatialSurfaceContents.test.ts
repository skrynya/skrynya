import { expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import SpatialSurfaceContents from '@/components/spatial/SpatialSurfaceContents.vue';
import SpatialSurfaceObjectRow from '@/components/spatial/SpatialSurfaceObjectRow.vue';
import type { SpatialObject, SpatialSurface } from '@/types/spatial';

vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));

function object(overrides: Partial<SpatialObject>): SpatialObject {
    return {
        key: 'item:1',
        name: 'Item',
        kind: 'item',
        quantity: '1.0000',
        serial: null,
        dimension: { width: 100, depth: 100, height: 100 },
        pose: null,
        included: true,
        editable: true,
        image: null,
        href: '#',
        ...overrides,
    };
}

const surface: SpatialSurface = {
    key: 'room:1',
    label: 'Room',
    x: 0,
    y: 0,
    z: 0,
    width: 500,
    depth: 500,
    height: 500,
    schematic: false,
    objects: [
        object({
            name: 'Serial item',
            serial: 'SN-123',
            bundleInstanceId: 9,
            image: '/photo.webp',
        }),
        object({
            key: 'container:2',
            kind: 'container',
            name: 'Available box',
            included: false,
        }),
        object({
            key: 'equipment:3',
            kind: 'equipment',
            name: 'Unavailable cabinet',
            included: false,
            editable: false,
        }),
        object({
            key: 'equipment:4',
            kind: 'equipment',
            name: 'Included cabinet',
            editable: false,
        }),
    ],
};
const renderContents = (canEdit: boolean, objects = surface.objects) =>
    renderToString(
        createSSRApp({
            render: () =>
                h(SpatialSurfaceContents, {
                    surface: { ...surface, objects },
                    selected: 'item:1',
                    title: 'Included',
                    empty: 'No included objects',
                    canEdit,
                }),
        }),
    );

it('renders explicit membership groups and only editable candidates with their own actions', async () => {
    const html = await renderContents(true);
    expect(html).toContain('Included · Room (2)');
    expect(html).toContain('equipment.layout_available · Room (1)');
    expect(html).toContain(
        'aria-label="equipment.layout_remove_object: Serial item"',
    );
    expect(html).toContain(
        'aria-label="equipment.layout_add_object: Available box"',
    );
    expect(html).toContain('Included cabinet');
    expect(html).not.toContain(
        'equipment.layout_remove_object: Included cabinet',
    );
    expect(html).not.toContain('Unavailable cabinet');
    expect(html).toContain('SN-123');
    expect(html).toContain('item.bundle_instance #9');
    expect(html).toContain('src="/photo.webp"');
    expect(html).toContain('border-brand bg-brand-tint/10');
    expect(html).toContain('× 1');
});

it('keeps the included list readable without exposing editing actions or available objects', async () => {
    const html = await renderContents(false);
    expect(html).toContain('Serial item');
    expect(html).toContain('Included cabinet');
    expect(html).not.toContain('Available box');
    expect(html).not.toMatch(
        /aria-label="equipment.layout_(add|remove)_object/,
    );
    expect(await renderContents(false, [])).toContain('No included objects');
});

it('disables available-row selection and membership action while busy', async () => {
    const html = await renderToString(
        createSSRApp({
            render: () =>
                h(SpatialSurfaceObjectRow, {
                    entry: surface.objects[1],
                    selected: false,
                    canEdit: true,
                    busy: true,
                }),
        }),
    );
    const buttons = html.match(/<button[^>]*>/g) ?? [];
    expect(buttons).toHaveLength(2);
    expect(buttons.every((button) => /\bdisabled\b/.test(button))).toBe(true);
    expect(html).toContain(
        'aria-label="equipment.layout_add_object: Available box"',
    );
});
