import { expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import SystemInfoIcon from '@/components/system-info/SystemInfoIcon.vue';
import SystemInfoMetricCard from '@/components/system-info/SystemInfoMetricCard.vue';
import SystemInfoSectionCard from '@/components/system-info/SystemInfoSectionCard.vue';

vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));

it('renders observable disk progress and explicitly unavailable service status', async () => {
    const metric = await renderToString(
        createSSRApp({
            render: () =>
                h(SystemInfoMetricCard, {
                    metric: {
                        key: 'disk',
                        title: 'Диск',
                        icon: 'hard-drive',
                        value: '95%',
                        detail: '5 GB',
                        status: null,
                        progress: 95,
                    },
                }),
        }),
    );
    expect(metric).toContain('role="progressbar"');
    expect(metric).toContain('aria-valuenow="95"');
    expect(metric).toContain('bg-warning');
    const section = await renderToString(
        createSSRApp({
            render: () =>
                h(SystemInfoSectionCard, {
                    section: {
                        key: 'services',
                        title: 'Сервіси',
                        icon: 'server',
                        fields: [
                            {
                                key: 'redis',
                                label: 'Redis',
                                value: 'Недоступно',
                                tone: 'error',
                            },
                        ],
                    },
                }),
        }),
    );
    expect(section).toContain('text-error-text');
    expect(section).toContain('Недоступно');
});

it('renders bundled brand assets for both themes instead of remote placeholders', async () => {
    const html = await renderToString(
        createSSRApp({
            render: () =>
                h(SystemInfoIcon, {
                    name: 'selfhst:meilisearch-dark',
                    darkName: 'selfhst:meilisearch-light',
                }),
        }),
    );
    expect(html.match(/<svg/g)).toHaveLength(2);
    expect(html).toContain('dark:hidden');
    expect(html).toContain('dark:block');
    expect(html).toContain('bg-transparent');
    const logo = await renderToString(
        createSSRApp({
            render: () => h(SystemInfoIcon, { name: 'logos:postgresql' }),
        }),
    );
    expect(logo).toContain('<svg');
    expect(logo).toContain('bg-transparent');
    const php = await renderToString(
        createSSRApp({ render: () => h(SystemInfoIcon, { name: 'bxl:php' }) }),
    );
    expect(php).toContain('<svg');
    expect(php).toContain('text-brand');
});
