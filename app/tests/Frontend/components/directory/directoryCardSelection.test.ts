import { describe, expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import DirectoryImageCard from '@/components/directory/DirectoryImageCard.vue';
import DirectorySelectionToolbar from '@/components/directory/DirectorySelectionToolbar.vue';

vi.mock('@/composables/useTranslation', () => ({
    __: (key: string, params?: Record<string, unknown>) =>
        params ? key + ' ' + Object.values(params).join(' ') : key,
}));
vi.mock('@inertiajs/vue3', () => ({
    Link: {
        props: ['href'],
        setup:
            (props: { href: string }, { slots }: any) =>
            () =>
                h('a', { href: props.href }, slots.default?.()),
    },
}));

const card = (selectable: boolean, selected: boolean, cover: boolean) =>
    renderToString(
        createSSRApp({
            render: () =>
                h(
                    DirectoryImageCard,
                    {
                        selectable,
                        selected,
                        selectionName: 'Box 42',
                        active: false,
                    },
                    {
                        avatar: () => h('img', { src: '/avatar.webp' }),
                        title: () =>
                            h('a', { href: '/container/42' }, 'Box 42'),
                        ...(cover
                            ? { cover: () => h('img', { src: '/cover.webp' }) }
                            : {}),
                    },
                ),
        }),
    );

describe('common directory selection', () => {
    it('uses one accessible card checkbox without obscuring the avatar or link', async () => {
        const compact = await card(true, true, false);
        expect(compact.match(/role="checkbox"/g)).toHaveLength(1);
        expect(compact).toContain('aria-checked="true"');
        expect(compact).toContain('item.select_named Box 42');
        expect(compact).toContain('ring-1 ring-brand/30');
        expect(compact).toContain('href="/container/42"');
        expect(compact).toContain('src="/avatar.webp"');
        expect(compact).toContain('data-entity-active="false"');
        const withCover = await card(true, false, true);
        expect(withCover.match(/role="checkbox"/g)).toHaveLength(1);
        expect(withCover).toContain('aria-checked="false"');
        expect(withCover).toContain('absolute top-2 left-2');
        expect(await card(false, false, false)).not.toContain(
            'role="checkbox"',
        );
    });

    it('shows mixed page selection and the total even without a container-draft link', async () => {
        const html = await renderToString(
            createSSRApp({
                render: () =>
                    h(DirectorySelectionToolbar, {
                        pageIds: [1, 2],
                        selectedIds: [1, 3],
                        busy: false,
                        limit: 100,
                    }),
            }),
        );
        expect(html).toContain('aria-checked="mixed"');
        expect(html).toContain('item.view_selection 2');
        expect(html).toContain('item.selection_hidden 1');
        expect(html).not.toContain('href=');
    });
});
