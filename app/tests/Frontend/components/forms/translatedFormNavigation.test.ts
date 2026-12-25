import { describe, expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h, ref } from 'vue';
import { renderToString } from 'vue/server-renderer';
import TranslatedFormTabs from '@/components/forms/TranslatedFormTabs.vue';

vi.mock('@/composables/useTranslation', () => ({
    useTranslation: () => ({
        __: (key: string) => key,
        currentLocale: ref('uk'),
        availableLocales: ref([{ code: 'uk', label: 'Українська' }]),
    }),
}));
vi.mock('@/components/LanguagePicker.vue', () => ({
    default: { render: () => h('div') },
}));

const groups = [
    { key: 'general', errorKeys: ['name'], fields: [] },
    { key: 'appearance', errorKeys: ['image'], fields: [] },
];

function renderForm(errors: Record<string, string> = {}, disabled = false) {
    const app = createSSRApp({
        render: () =>
            h(TranslatedFormTabs, {
                groups,
                fields: [
                    { locale: 'uk', key: 'name', label: 'Name', max: 100 },
                ],
                translations: {},
                errors,
                disabled,
            }),
    });
    app.directive('focus', {});
    return renderToString(app);
}

describe('responsive form section navigation', () => {
    it('uses the selected section in the dropdown and preserves desktop tabs', async () => {
        const html = await renderForm();
        expect(html).toContain('aria-label="common_ui.form_sections: general"');
        expect(html).toContain('aria-haspopup="menu"');
        expect(html).toContain('@min-[28rem]:hidden');
        expect(html).toContain('@min-[28rem]:flex');
        expect(html).toContain('appearance');
        expect(html).toContain('common_ui.translations');
    });

    it('shows the invalid section and error count while keeping navigation disabled when busy', async () => {
        const html = await renderForm({ image: 'Invalid image' }, true);
        expect(html).toContain(
            'aria-label="common_ui.form_sections: appearance"',
        );
        expect(html).toContain('variant="destructive"');
        expect(html).toMatch(
            /<button[^>]*disabled[^>]*aria-label="common_ui.form_sections: appearance"|<button[^>]*aria-label="common_ui.form_sections: appearance"[^>]*disabled/,
        );
    });
});
