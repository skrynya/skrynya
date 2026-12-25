import { describe, expect, it } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import EntitySectionLinks from '@/components/directory/EntitySectionLinks.vue';
import type { EntitySectionEntry } from '@/types/entity-sections';

describe('configured entity section navigation', () => {
    it('supports a summary tab without a badge and a zero-count access tab', async () => {
        const html = await renderToString(
            createSSRApp({
                render: () =>
                    h(EntitySectionLinks, {
                        entries: [
                            {
                                key: 'overview',
                                label: 'Overview',
                                icon: 'building-2',
                                href: '/organizations/1',
                            },
                            {
                                key: 'roles',
                                label: 'Roles',
                                icon: 'shield-check',
                                count: 0,
                                href: '/organizations/1?tab=roles',
                            },
                        ],
                        active: 'overview',
                        label: 'Sections',
                    }),
            }),
        );
        expect(html).toContain('Overview');
        expect(html).toContain('Roles');
        expect(html.match(/tabular-nums/g)).toHaveLength(1);
        expect(html).toContain('aria-current="page"');
    });

    it('renders the supplied entries only, marks the active link, and preserves counts', async () => {
        const entries: EntitySectionEntry[] = [
            {
                key: 'custom',
                label: 'Custom section',
                icon: 'box',
                count: 42,
                href: '/custom?section=custom',
                emptyLabel: 'Empty',
                action: null,
            },
            {
                key: 'rooms',
                label: 'Rooms',
                icon: 'house',
                count: 0,
                href: '/custom?section=rooms',
                emptyLabel: 'Empty',
                action: null,
            },
        ];
        const html = await renderToString(
            createSSRApp({
                render: () =>
                    h(EntitySectionLinks, {
                        entries,
                        active: 'custom',
                        label: 'Sections',
                    }),
            }),
        );
        expect(html).toContain('Custom section');
        expect(html).toContain('Rooms');
        expect(html).toContain('42');
        expect(html).toContain('aria-label="Sections: Custom section"');
        expect(html).toContain('aria-haspopup="menu"');
        expect(html).toContain('@min-[48rem]:hidden');
        expect(html).toContain('@min-[48rem]:flex');
        expect(html).toContain('aria-current="page"');
        expect(html).toContain('rounded-t-lg');
        expect(html).toContain('rounded-b-none');
        expect(html).toContain('border-b-2');
        expect(html.match(/aria-current="page"/g)).toHaveLength(1);
        expect(html).toContain('/custom?section=custom');
        expect(html).not.toContain('Equipment');
    });
});
