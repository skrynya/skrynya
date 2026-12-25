import { describe, expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h, ref } from 'vue';
import { renderToString } from 'vue/server-renderer';
import LanguageSwitcher from '@/components/workspace/LanguageSwitcher.vue';

vi.mock('@/composables/useTranslation', () => ({
    useTranslation: () => ({
        currentLocale: ref('uk'),
        availableLocales: ref([
            { code: 'uk', label: 'Українська', flag: 'UA' },
            { code: 'en', label: 'English', flag: 'GB' },
        ]),
    }),
}));

async function render(expanded: boolean) {
    return renderToString(
        createSSRApp({
            render: () => h(LanguageSwitcher, { label: 'Мова', expanded }),
        }),
    );
}

describe('sidebar language switcher', () => {
    it('displays the active locale in both expanded and collapsed sidebar modes', async () => {
        const expanded = await render(true);
        const collapsed = await render(false);
        for (const html of [expanded, collapsed]) {
            expect(html).toContain('aria-label="Мова: Українська"');
            expect(html).toContain('aria-haspopup="menu"');
            expect(html).toContain('title="Українська"');
        }
        expect(expanded).toContain('>Українська<');
        expect(collapsed).not.toContain('>Українська<');
    });
});
