import { expect, it } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import AppLogo from '@/components/AppLogo.vue';

it('uses a smaller wordmark on mobile without changing the desktop logo', async () => {
    const render = (props: { compact?: boolean; iconOnly?: boolean }) =>
        renderToString(createSSRApp({ render: () => h(AppLogo, props) }));
    expect(await render({ compact: true })).toContain('w-36');
    expect(await render({})).toContain('w-40');
    expect(await render({ iconOnly: true })).toContain('size-9');
});
