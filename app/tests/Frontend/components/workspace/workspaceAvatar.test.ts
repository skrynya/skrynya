import { describe, expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import EntityHeroHeader from '@/components/directory/EntityHeroHeader.vue';
import EntitySectionCard from '@/components/directory/EntitySectionCard.vue';
import CatalogCard from '@/components/catalog/CatalogCard.vue';
import type { AvatarColorMode } from '@/types/ui';

vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));

const renderAvatar = (
    color?: string,
    image?: string,
    colorMode?: AvatarColorMode,
) =>
    renderToString(
        createSSRApp({
            render: () =>
                h(WorkspaceAvatar, {
                    fallback: 'tag',
                    color,
                    image,
                    colorMode,
                }),
        }),
    );

describe('entity-specific avatar color', () => {
    it('uses the selected color and readable foreground on both light and dark colors', async () => {
        expect(await renderAvatar('#112233')).toContain(
            'background-color:#112233;color:#ffffff',
        );
        expect(await renderAvatar('#ffdd00')).toContain(
            'background-color:#ffdd00;color:#000000',
        );
    });

    it('renders brand icons in their exact foreground color without a colored background', async () => {
        const html = await renderAvatar('#112233', undefined, 'icon');
        expect(html).toContain('bg-transparent');
        expect(html).toContain('style="color:#112233;"');
        expect(html).not.toContain('background-color:#112233');
        expect(html).not.toContain('bg-brand-tint');
        const image = await renderAvatar('#112233', '/brand.webp', 'icon');
        expect(image).toContain('src="/brand.webp"');
        expect(image).not.toContain('style="color:#112233;"');
    });

    it('passes foreground-only color through brand cards, related cards and heroes', async () => {
        const row = {
            id: 1,
            name: 'Brand',
            icon: 'award',
            image: null,
            color: '#112233',
            colorMode: 'icon' as const,
            parent: null,
            href: '/brands/1',
            stats: [],
        };
        for (const component of [
            h(CatalogCard, {
                row,
                fallback: 'award',
                editable: false,
                deletable: false,
            }),
            h(EntitySectionCard, { row, fallback: 'award' }),
            h(EntityHeroHeader, {
                title: row.name,
                backLabel: 'Brands',
                backHref: '/brands',
                fallback: 'award',
                color: row.color,
                colorMode: row.colorMode,
            }),
        ]) {
            const html = await renderToString(
                createSSRApp({ render: () => component }),
            );
            expect(html).toContain('bg-transparent');
            expect(html).toContain('style="color:#112233;"');
            expect(html).not.toContain('background-color:#112233');
        }
    });

    it('preserves images and the default theme for absent or invalid colors', async () => {
        expect(await renderAvatar('#112233', '/brand.webp')).toContain(
            'src="/brand.webp"',
        );
        expect(await renderAvatar('#112233', '/brand.webp')).not.toContain(
            'background-color:#112233',
        );
        expect(await renderAvatar('invalid')).not.toContain(
            'background-color:invalid',
        );
        expect(await renderAvatar()).toContain('bg-brand-tint');
    });

    it('passes the entity color through the shared details hero', async () => {
        const html = await renderToString(
            createSSRApp({
                render: () =>
                    h(EntityHeroHeader, {
                        title: 'Brand',
                        backLabel: 'Brands',
                        backHref: '/brands',
                        fallback: 'award',
                        color: '#112233',
                    }),
            }),
        );
        expect(html).toContain('background-color:#112233;color:#ffffff');
    });
});
