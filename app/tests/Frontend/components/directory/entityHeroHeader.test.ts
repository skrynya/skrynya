import { describe, expect, it } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import EntityHeroHeader from '@/components/directory/EntityHeroHeader.vue';

const props = {
    title: 'First floor',
    backLabel: 'Floors',
    backHref: '/floors',
    fallback: 'layers',
    breadcrumbs: [
        { title: 'Locations', href: '/locations' },
        { title: 'House', href: '/locations/1' },
        { title: 'First floor', href: '/floors/1' },
    ],
};

async function renderHero(cover?: string, active?: boolean) {
    return renderToString(
        createSSRApp({
            render: () =>
                h(EntityHeroHeader, {
                    ...props,
                    cover,
                    ...(active === undefined ? {} : { active }),
                }),
        }),
    );
}

describe('compact entity hero', () => {
    it('does not reserve a cover-sized blank banner and links to parent entities', async () => {
        const html = await renderHero();
        expect(html).not.toContain('sm:h-56');
        expect(html).toContain('size-16');
        expect(html).toContain('href="/locations/1"');
        expect(html).toContain('First floor');
    });
    it('contains organization logos without cropping and renders header actions', async () => {
        const html = await renderToString(
            createSSRApp({
                render: () =>
                    h(
                        EntityHeroHeader,
                        {
                            ...props,
                            title: 'Organization',
                            image: '/logo.png',
                            avatarCover: false,
                        },
                        {
                            actions: () => h('button', 'Switch organization'),
                        },
                    ),
            }),
        );
        expect(html).toContain('src="/logo.png"');
        expect(html).toContain('object-contain');
        expect(html).not.toContain('object-cover');
        expect(html).toContain('Switch organization');
        expect(html).not.toContain('data-entity-active=');
    });

    it('uses the same activity styling and does not mark floors inactive', async () => {
        expect(await renderHero()).not.toContain('data-entity-active=');
        expect(await renderHero('/media/cover.webp', true)).toContain(
            'data-entity-active="true"',
        );
        const inactive = await renderHero('/media/cover.webp', false);
        expect(inactive).toContain('data-entity-active="false"');
        expect(inactive).toContain('entity-state-media');
        expect(inactive).toContain('href="/floors"');
    });

    it('retains the actual cover and overlapping avatar when a cover exists', async () => {
        const html = await renderHero('/media/cover.webp');
        expect(html).toContain('src="/media/cover.webp"');
        expect(html).toContain('sm:h-56');
        expect(html).toContain('-mt-12');
    });
});
