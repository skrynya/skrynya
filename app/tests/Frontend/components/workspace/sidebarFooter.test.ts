import { expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import SidebarFooter from '@/components/workspace/SidebarFooter.vue';
import type { WorkspaceData, WorkspaceNavItem } from '@/types/workspace';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ url: '/system-info', props: {} }),
    Link: {
        props: ['href'],
        setup:
            (
                props: { href: string },
                { slots }: { slots: { default?: () => unknown } },
            ) =>
            () =>
                h('a', { href: props.href }, slots.default?.() as never),
    },
}));
vi.mock('@/components/workspace/LanguageSwitcher.vue', () => ({
    default: { render: () => h('div', { 'data-switcher': 'language' }) },
}));
vi.mock('@/components/workspace/LocationSwitcher.vue', () => ({
    default: { render: () => h('div', { 'data-switcher': 'location' }) },
}));
vi.mock('@/components/workspace/OrganizationSwitcher.vue', () => ({
    default: { render: () => h('div', { 'data-switcher': 'organization' }) },
}));

const item: WorkspaceNavItem = {
    key: 'system_info',
    label: 'Інформація про систему',
    icon: 'info',
    href: '/system-info',
    children: [],
};
const render = (
    footerItems: WorkspaceNavItem[],
    expanded: boolean,
    mobile = false,
    canViewLocations = false,
) =>
    renderToString(
        createSSRApp({
            render: () =>
                h(SidebarFooter, {
                    workspace: {
                        footerItems,
                        canViewLocations,
                        version: '2026.12.1',
                        copy: {
                            language: 'Мова',
                            coming_soon: 'Недоступно',
                            more_settings: 'Інші налаштування',
                        },
                    } as WorkspaceData,
                    name: 'Skrynya',
                    expanded,
                    mobile,
                }),
        }),
    );

it('places the permission-filtered system information link below the organization switcher and above the version', async () => {
    const expanded = await render([item], true);
    expect(expanded).toContain('href="/system-info"');
    expect(expanded).toContain('aria-current="page"');
    expect(expanded.indexOf('data-switcher="organization"')).toBeLessThan(
        expanded.indexOf('href="/system-info"'),
    );
    expect(expanded.indexOf('href="/system-info"')).toBeLessThan(
        expanded.indexOf('v2026.12.1'),
    );
    const collapsed = await render([item], false);
    expect(collapsed).toContain('href="/system-info"');
    expect(collapsed).toContain('aria-label="Інформація про систему"');
    expect(await render([], true)).not.toContain('href="/system-info"');
});

it('keeps only the organization switcher visible initially in the mobile footer', async () => {
    const mobile = await render([item], true, true, true);
    expect(mobile).toContain('data-switcher="organization"');
    expect(mobile).toContain('Інші налаштування');
    expect(mobile).toContain('aria-expanded="false"');
    expect(mobile).not.toContain('data-switcher="language"');
    expect(mobile).not.toContain('data-switcher="location"');
    expect(mobile).not.toContain('href="/system-info"');

    const desktop = await render([item], true, false, true);
    expect(desktop).toContain('data-switcher="language"');
    expect(desktop).toContain('data-switcher="location"');
    expect(desktop).toContain('data-switcher="organization"');
    expect(desktop).not.toContain('Інші налаштування');
});
