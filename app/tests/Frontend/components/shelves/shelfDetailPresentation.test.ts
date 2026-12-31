import { expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import {
    shelfDetailConfig,
    shelfInformationFields,
    shelfRoute,
} from '@/components/shelves/shelfDetailPresentation';
import ShelfDetails from '@/components/shelves/ShelfDetails.vue';
import type {
    ShelfDetailProps,
    ShelfRoute,
    ShelfSection,
} from '@/types/shelves';

vi.mock('@/components/shelves/ShelfInformation.vue', () => ({
    default: { render: () => h('div', 'information-panel') },
}));
vi.mock('@/components/shelves/ShelfItemsPanel.vue', () => ({
    default: {
        props: ['target', 'shelfName', 'canManage', 'contents'],
        setup: (props: { target: ShelfRoute; canManage: boolean }) => () =>
            h('div', `items:${props.target.shelf}:${props.canManage}`),
    },
}));
vi.mock('@/components/shelves/ShelfContainersPanel.vue', () => ({
    default: {
        props: ['target', 'shelfName', 'canManage', 'containers'],
        setup: (props: { target: ShelfRoute; canManage: boolean }) => () =>
            h('div', `containers:${props.target.shelf}:${props.canManage}`),
    },
}));
vi.mock('@/components/equipment/EquipmentLayoutPanel.vue', () => ({
    default: {
        props: ['context', 'equipment', 'scene', 'fixedShelfId'],
        setup:
            (props: {
                fixedShelfId: number;
                context: { canEditLayout: boolean };
            }) =>
            () =>
                h(
                    'div',
                    `layout:${props.fixedShelfId}:${props.context.canEditLayout}`,
                ),
    },
}));

const page = {
    data: [],
    total: 0,
    current_page: 1,
    last_page: 1,
    prev_page_url: null,
    next_page_url: null,
};
const props: ShelfDetailProps = {
    organization: { id: 10, name: 'Organization' },
    equipment: { id: 20, name: 'Cabinet', href: '/equipments/10/20' },
    shelf: {
        id: 30,
        name: 'Shelf',
        sectionName: 'Left',
        sectionId: 25,
        order: 2,
        thickness: null,
        dimension: { width: 310, height: 350, depth: 300 },
        dimensions: null,
        edit: {},
        objects: [],
    },
    canEditShelf: true,
    canManageContents: false,
    canManageContainers: true,
    canEditLayout: false,
    schema: null,
    activeSection: 'contents',
    sections: ['information', 'contents', 'containers', 'layout'],
    itemsCount: 0,
    containersCount: 2,
    contents: page,
    containers: page,
    scene: {
        epoch: 'epoch',
        dimension: { width: 310, height: 350, depth: 300 },
        thickness: null,
        order: 'top_to_bottom',
        sections: [],
        objects: [],
    },
};
const t = (key: string) => key;

it('keeps scoped routes, breadcrumb links, permission flags and exact direct counts', () => {
    expect(shelfRoute(props)).toEqual({
        organization: 10,
        equipment: 20,
        shelf: 30,
    });
    expect(shelfDetailConfig(props, t)).toMatchObject({
        title: 'Shelf',
        backHref: '/equipments/10/20',
        actions: { canEdit: true, canDelete: false },
        hero: {
            breadcrumbs: [
                { href: '/equipments/10' },
                { href: '/equipments/10/20' },
                { href: '/equipments/10/20/shelves/30' },
            ],
        },
        sections: {
            active: 'contents',
            entries: [
                { key: 'information', count: null },
                {
                    key: 'contents',
                    count: 0,
                    href: '/equipments/10/20/shelves/30?section=contents',
                },
                { key: 'containers', count: 2 },
                { key: 'layout', count: null },
            ],
        },
    });
});
it('uses authorized sections only, never inventing a section when data is missing', () => {
    expect(
        shelfDetailConfig(
            {
                ...props,
                canEditShelf: false,
                sections: ['information'],
                itemsCount: null,
            },
            t,
        ),
    ).toMatchObject({
        actions: { canEdit: false, canDelete: false },
        sections: { active: 'information', entries: [{ key: 'information' }] },
    });
    expect(
        shelfDetailConfig({ ...props, sections: [] }, t).sections,
    ).toMatchObject({ active: null, entries: [] });
});
it('retains position and nullable thickness without changing their format', () => {
    expect(
        shelfInformationFields(props, t).map(({ key, value }) => ({
            key,
            value,
        })),
    ).toEqual([
        { key: 'equipment', value: 'Cabinet' },
        { key: 'section', value: 'Left' },
        { key: 'order', value: '2' },
        { key: 'thickness', value: null },
    ]);
    expect(
        shelfInformationFields(
            { ...props, shelf: { ...props.shelf, thickness: 18 } },
            t,
        ).at(-1)?.value,
    ).toBe('18');
});
function render(
    active: ShelfSection,
    overrides: Partial<ShelfDetailProps> = {},
) {
    return renderToString(
        createSSRApp({
            render: () =>
                h(ShelfDetails, {
                    ...props,
                    ...overrides,
                    active,
                    target: shelfRoute(props),
                }),
        }),
    );
}
it('delegates the active section to its own panel with the original permission and focused shelf', async () => {
    expect(await render('information')).toContain('information-panel');
    expect(await render('contents')).toContain('items:30:false');
    expect(await render('containers')).toContain('containers:30:true');
    expect(await render('layout')).toContain('layout:30:false');
    expect(await render('contents', { contents: null })).not.toContain(
        'items:',
    );
    expect(await render('layout', { scene: null })).not.toContain('layout:');
});
