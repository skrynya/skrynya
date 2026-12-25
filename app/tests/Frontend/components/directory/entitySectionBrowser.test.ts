import { describe, expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import EntitySectionBrowser from '@/components/directory/EntitySectionBrowser.vue';
import type { EntitySections } from '@/types/entity-sections';

vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));

const sections: EntitySections['sections'] = {
    floors: {
        data: [
            {
                id: 1,
                name: 'Main floor',
                href: '/floors/1',
                image: '/media/floor.webp',
                stats: [
                    { key: 'rooms', label: 'Rooms', icon: 'house', count: 3 },
                ],
            },
        ],
        total: 1,
        current_page: 1,
        last_page: 1,
        prev_page_url: null,
        next_page_url: null,
    },
    rooms: {
        data: [],
        total: 0,
        current_page: 1,
        last_page: 1,
        prev_page_url: null,
        next_page_url: null,
    },
};
const sectionNavigation: EntitySections['sectionNavigation'] = [
    {
        key: 'floors',
        label: 'Floors',
        icon: 'layers',
        emptyLabel: 'Empty',
        count: 1,
        href: '/location?section=floors',
        action: { key: 'add-floor', icon: 'plus', label: 'Add floor' },
    },
    {
        key: 'rooms',
        label: 'Rooms',
        icon: 'house',
        emptyLabel: 'Empty',
        count: 0,
        href: '/location?section=rooms',
        action: null,
    },
];

async function renderSection(activeSection: string) {
    return renderToString(
        createSSRApp({
            render: () =>
                h(EntitySectionBrowser, {
                    sectionNavigation,
                    sections,
                    activeSection,
                }),
        }),
    );
}

describe('entity section header alignment', () => {
    it('keeps the same header height with and without the contextual action', async () => {
        const floors = await renderSection('floors');
        const rooms = await renderSection('rooms');
        const header = (html: string) =>
            html.match(
                /<header[^>]*class="([^"]*min-h-11[^"]*)"[^>]*>[\s\S]*?<\/header>/,
            );
        const floorHeader = header(floors);
        const roomHeader = header(rooms);
        expect(floorHeader?.[0]).toContain('Floors');
        expect(floorHeader?.[0]).toContain('Add floor');
        expect(roomHeader?.[0]).toContain('Rooms');
        expect(roomHeader?.[0]).not.toContain('Add floor');
        expect(floors.match(/aria-current="page"/g)).toHaveLength(1);
        expect(floors).toContain('href="/floors/1"');
        expect(floors).toContain('src="/media/floor.webp"');
        expect(floors).toContain('@min-[60rem]:grid-cols-3');
        expect(floors).not.toContain('grid-cols-[15rem_minmax(0,1fr)]');
        expect(floors).toContain('Rooms:');
        expect(floorHeader?.[1]).toBe(roomHeader?.[1]);
        expect(rooms).toContain('Empty');
    });
});
