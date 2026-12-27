import { describe, expect, it } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import DirectoryNavigationLayout from '@/components/directory/DirectoryNavigationLayout.vue';

describe('responsive directory navigation', () => {
    it('shows the selected mobile menu trigger and preserves the desktop links', async () => {
        const html = await renderToString(
            createSSRApp({
                render: () =>
                    h(
                        DirectoryNavigationLayout,
                        {
                            title: 'Users and access',
                            navigationLabel: 'Access navigation',
                            active: 'roles',
                            tabs: [
                                {
                                    key: 'users',
                                    label: 'Users',
                                    icon: 'users',
                                    href: '/users',
                                    count: 8,
                                },
                                {
                                    key: 'roles',
                                    label: 'Roles',
                                    icon: 'shield-check',
                                    href: '/roles',
                                    count: 0,
                                },
                            ],
                        },
                        { default: () => h('p', 'Role content') },
                    ),
            }),
        );
        expect(html).toContain('aria-label="Access navigation: Roles"');
        expect(html).toContain('aria-haspopup="menu"');
        expect(html).toContain('@min-[48rem]:hidden');
        expect(html).toContain('@min-[48rem]:flex');
        expect(html).toContain('href="/users"');
        expect(html).toContain('href="/roles"');
        expect(html).toContain('aria-current="page"');
        expect(html).toContain('Role content');
        expect(html).not.toContain('Permissions');
        expect(html).not.toContain('overflow-x-auto');
    });
});
