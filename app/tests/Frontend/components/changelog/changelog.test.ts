import { expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import ChangelogReleaseCard from '@/components/changelog/ChangelogReleaseCard.vue';
import ChangelogCategoryFilter from '@/components/changelog/ChangelogCategoryFilter.vue';

vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));

it('renders release dates, active version, localized notes and category groups as safe text', async () => {
    const html = await renderToString(
        createSSRApp({
            render: () =>
                h(ChangelogReleaseCard, {
                    release: {
                        id: '1',
                        version: '2026.12.2',
                        date: '2026-12-22',
                        categories: { fixed: ['Виправлено <script>'] },
                    },
                    categories: ['added', 'changed', 'fixed'],
                    locale: 'uk',
                    currentVersion: '2026.12.2',
                }),
        }),
    );
    expect(html).toContain('v2026.12.2');
    expect(html).toContain('грудня');
    expect(html).toContain('changelog.fixed');
    expect(html).not.toContain('changelog.added');
    expect(html).toContain('changelog.current_version');
    expect(html).toContain('&lt;script&gt;');
});

it('preserves explicit category filtering and an accessible selected state', async () => {
    const html = await renderToString(
        createSSRApp({
            render: () =>
                h(ChangelogCategoryFilter, {
                    categories: ['added', 'fixed'],
                    active: 'fixed',
                }),
        }),
    );
    expect(html).toContain('href="/changelog?category=fixed"');
    expect(html).toContain('aria-current="true"');
    expect(html).toContain('href="/changelog"');
});
