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

function renderForm(
    errors: Record<string, string> = {},
    disabled = false,
    sections = groups,
    translated = true,
) {
    const app = createSSRApp({
        render: () =>
            h(TranslatedFormTabs, {
                groups: sections,
                fields: translated
                    ? [{ locale: 'uk', key: 'name', label: 'Name', max: 100 }]
                    : [],
                translations: {},
                errors,
                disabled,
            }),
    });
    app.directive('focus', {});
    return renderToString(app);
}

describe('responsive form section navigation', () => {
    it('uses only the dropdown at every width and keeps hidden fieldsets mounted', async () => {
        const html = await renderForm();
        expect(html).toContain('aria-label="common_ui.form_sections: general"');
        expect(html).toContain('aria-haspopup="menu"');
        expect(html).not.toContain('role="tablist"');
        expect(html).not.toContain('role="tab"');
        expect(html).toMatch(
            /<fieldset[^>]*aria-label="appearance"[^>]*disabled/,
        );
        expect(html).toContain('display:none');
        expect(html).toContain('appearance');
        expect(html).toContain('common_ui.translations');
    });

    it('uses the same dropdown for four sections and skips it for one section', async () => {
        const html = await renderForm({}, false, [
            ...groups,
            { key: 'dimensions', errorKeys: ['dimension'], fields: [] },
        ]);
        expect(html).toContain('aria-haspopup="menu"');
        expect(html).not.toContain('role="tablist"');
        expect(html).toContain('aria-label="dimensions"');
        expect(await renderForm({}, false, [groups[0]!], false)).not.toContain(
            'aria-haspopup="menu"',
        );
        const translationsOnly = await renderForm({}, false, [], true);
        expect(translationsOnly).not.toContain('aria-haspopup="menu"');
        expect(translationsOnly).toContain(
            'aria-label="common_ui.translations"',
        );
    });

    it('shows the invalid section and error count while keeping navigation disabled when busy', async () => {
        const html = await renderForm({ image: 'Invalid image' }, true);
        expect(html).toContain(
            'aria-label="common_ui.form_sections: appearance"',
        );
        expect(html).toContain('variant="error"');
        expect(html).toContain('text-error-text');
        expect(html).toMatch(
            /<button[^>]*disabled[^>]*aria-label="common_ui.form_sections: appearance"|<button[^>]*aria-label="common_ui.form_sections: appearance"[^>]*disabled/,
        );
    });
});
