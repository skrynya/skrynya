import { describe, expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h, type Component } from 'vue';
import { renderToString } from 'vue/server-renderer';
import EntityDirectoryPage from '@/components/directory/EntityDirectoryPage.vue';
import EntityDetailsPage from '@/components/directory/EntityDetailsPage.vue';
import type {
    EntityDirectoryConfig,
    EntityDirectoryData,
    EntityDetailsConfig,
} from '@/types/entity-pages';

vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));
vi.mock('@inertiajs/vue3', async (importOriginal) => ({
    ...(await importOriginal<typeof import('@inertiajs/vue3')>()),
    Head: { render: () => null },
}));

const page: EntityDirectoryData<{ id: number; name: string }> = {
    data: [
        { id: 1, name: 'Kitchen' },
        { id: 2, name: 'Garage' },
    ],
    current_page: 1,
    last_page: 2,
    prev_page_url: null,
    next_page_url: '/entities?page=2',
    total: 3,
};
const listConfig: EntityDirectoryConfig = {
    title: 'Entities',
    description: 'Manage entities',
    create: { label: 'Add entity', enabled: true, showInEmpty: true },
    empty: {
        title: 'No entities',
        description: 'Try another search',
        icon: 'box',
    },
    grid: 'cards',
    search: { label: 'Find entities' },
    filter: {
        title: 'Filters',
        description: 'Filter records',
        resetLabel: 'Clear filters',
        groups: [
            {
                key: 'type',
                label: 'Type',
                icon: 'box',
                kind: 'choice',
                options: [
                    { value: 'test', label: 'Test', icon: 'box', count: 2 },
                ],
            },
        ],
        values: { type: 'test' },
        activeCount: 1,
    },
    sort: {
        label: 'Sort',
        value: 'newest',
        options: [{ value: 'newest', label: 'Newest first' }],
    },
};
const detailConfig: EntityDetailsConfig = {
    title: 'Entity',
    backLabel: 'Entities',
    backHref: '/entities',
    hero: { cover: '/cover.webp', image: '/avatar.webp', fallback: 'box' },
    wide: true,
};

function renderList(config: EntityDirectoryConfig, data = page) {
    return renderToString(
        createSSRApp({
            render: () =>
                h(
                    EntityDirectoryPage as Component,
                    { config, page: data, query: 'Kitchen' },
                    {
                        card: ({
                            row,
                        }: {
                            row: { id: number; name: string };
                        }) => h('article', { 'data-id': row.id }, row.name),
                        dialogs: () => h('div', { 'data-test': 'list-dialog' }),
                    },
                ),
        }),
    );
}

function renderDetails(config: EntityDetailsConfig) {
    return renderToString(
        createSSRApp({
            render: () =>
                h(
                    EntityDetailsPage,
                    { config },
                    {
                        header: () => h('span', 'Custom summary'),
                        before: () => h('p', 'Description'),
                        section: ({ active }: { active: string | null }) =>
                            h('p', 'Custom section: ' + active),
                        dialogs: () =>
                            h('div', { 'data-test': 'detail-dialog' }),
                    },
                ),
        }),
    );
}

describe('configurable entity pages', () => {
    it('renders configured list controls, cards, filtered counts and pagination', async () => {
        const html = await renderList(listConfig);
        expect(html).toContain('aria-label="Add entity"');
        expect(html).toContain('aria-label="Find entities"');
        expect(html).toContain('aria-label="Filters: 1"');
        expect(html).toContain('aria-label="Sort: Newest first"');
        expect(html).toContain('sm:grid-cols-2 xl:grid-cols-3');
        expect(html).toContain('Kitchen');
        expect(html).toContain('Garage');
        expect(html).toContain('/entities?page=2');
        expect(html).toContain('list-dialog');
        expect(html).not.toContain('No entities');
    });

    it('keeps an explicitly configured filter panel visible without results or options', async () => {
        const filter = {
            ...listConfig.filter!,
            groups: [],
            values: {},
            activeCount: 0,
        };
        const emptyPage = { ...page, data: [], total: 0 };
        const hidden = await renderList({ ...listConfig, filter }, emptyPage);
        expect(hidden).not.toContain('aria-label="Filters"');
        const html = await renderList(
            {
                ...listConfig,
                filter: { ...filter, emptyLabel: 'No filters available' },
            },
            emptyPage,
        );
        expect(html).toContain('aria-label="Filters"');
        expect(html).toContain('No filters available');
    });

    it('omits empty options and groups, but keeps selected zero-count options and their reset', async () => {
        const filter = {
            ...listConfig.filter!,
            groups: [
                {
                    key: 'type',
                    label: 'Data type',
                    icon: 'box',
                    kind: 'choice' as const,
                    options: [
                        {
                            value: null,
                            label: 'Every type',
                            icon: 'layers',
                            count: 0,
                        },
                        {
                            value: 'selected',
                            label: 'Selected zero',
                            icon: 'box',
                            count: 0,
                        },
                        {
                            value: 'empty',
                            label: 'Hidden zero',
                            icon: 'box',
                            count: 0,
                        },
                        {
                            value: 'positive',
                            label: 'Available type',
                            icon: 'box',
                            count: 2,
                        },
                        {
                            value: 'unknown',
                            label: 'Unknown count',
                            icon: 'box',
                            count: null,
                        },
                    ],
                },
                {
                    key: 'structure',
                    label: 'Empty group',
                    icon: 'layers',
                    kind: 'flags' as const,
                    options: [
                        {
                            key: 'has_rooms',
                            value: true,
                            label: 'Empty flag',
                            icon: 'box',
                            count: 0,
                        },
                    ],
                },
            ],
            values: { type: 'selected' },
            activeCount: 1,
        };
        const html = await renderList({ ...listConfig, filter });
        expect(html).toContain('Every type');
        expect(html).toContain('Selected zero');
        expect(html).toContain('Available type');
        expect(html).toContain('Unknown count');
        expect(html).not.toContain('Hidden zero');
        expect(html).not.toContain('Empty flag');
        expect(html).not.toContain('Empty group');
        const empty = await renderList({
            ...listConfig,
            filter: {
                ...filter,
                groups: [filter.groups[1]!],
                values: {},
                activeCount: 0,
            },
        });
        expect(empty).not.toContain('aria-label="Filters');
        expect(empty).not.toContain('lg:grid-cols-[15rem_minmax(0,1fr)]');
    });

    it('uses configured empty state without exposing create or unavailable filter/sort actions', async () => {
        const html = await renderList(
            {
                ...listConfig,
                filter: undefined,
                sort: undefined,
                create: { label: 'Add entity', enabled: false },
            },
            { ...page, data: [], total: 0, last_page: 1, next_page_url: null },
        );
        expect(html).toContain('No entities');
        expect(html).toContain('Try another search');
        expect(html).not.toContain('Add entity');
        expect(html).not.toContain('aria-label="Filters');
        expect(html).not.toContain('aria-label="Sort:');
        expect(html).not.toContain('/entities?page=2');
    });

    it('supports related list sections with the existing section action and permission-gated details actions', async () => {
        const html = await renderDetails({
            ...detailConfig,
            actions: { canEdit: true, canDelete: false },
            sections: {
                kind: 'related',
                data: {
                    sectionNavigation: [
                        {
                            key: 'rooms',
                            label: 'Rooms',
                            icon: 'house',
                            emptyLabel: 'No rooms',
                            count: 1,
                            href: '/entities/1?section=rooms',
                            action: {
                                key: 'add-room',
                                label: 'Add room',
                                icon: 'plus',
                            },
                        },
                    ],
                    activeSection: 'rooms',
                    sections: {
                        rooms: {
                            ...page,
                            data: [{ id: 1, name: 'Room A' }],
                            total: 1,
                            last_page: 1,
                            next_page_url: null,
                        },
                    },
                },
            },
        });
        expect(html).toContain('/cover.webp');
        expect(html).toContain('/avatar.webp');
        expect(html).toContain('Custom summary');
        expect(html).toContain('access.edit');
        expect(html).not.toContain('common_ui.more_actions');
        expect(html).toContain('Add room');
        expect(html).toContain('Room A');
        expect(html).toContain('detail-dialog');
        expect(html).not.toContain('Custom section:');
    });

    it('renders custom section slots and only authorized navigation entries', async () => {
        const permitted = await renderDetails({
            ...detailConfig,
            sections: {
                kind: 'custom',
                entries: [
                    {
                        key: 'overview',
                        label: 'Overview',
                        icon: 'box',
                        href: '/entities/1',
                    },
                    {
                        key: 'members',
                        label: 'Members',
                        icon: 'users',
                        count: 2,
                        href: '/entities/1?tab=members',
                    },
                ],
                active: 'members',
                label: 'Entity sections',
            },
        });
        expect(permitted).toContain('Custom section: members');
        expect(permitted).toContain('aria-label="Entity sections: Members"');
        expect(permitted).toContain('/entities/1?tab=members');
        const restricted = await renderDetails({
            ...detailConfig,
            sections: {
                kind: 'custom',
                entries: [],
                active: 'overview',
                label: 'Entity sections',
            },
        });
        expect(restricted).toContain('Custom section: overview');
        expect(restricted).not.toContain('Entity sections:');
        expect(restricted).not.toContain('access.edit');
        expect(restricted).not.toContain('common_ui.more_actions');
    });
});
