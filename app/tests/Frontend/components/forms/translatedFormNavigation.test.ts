import { describe, expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h, ref } from 'vue';
import { renderToString } from 'vue/server-renderer';
import TranslatedFormTabs from '@/components/forms/TranslatedFormTabs.vue';
import type { SchemaField } from '@/types/form-schema';
import {
    schemaFormGroups,
    visibleSchema,
} from '@/components/forms/schemaFormState';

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

const groups: { key: string; errorKeys: string[]; fields: SchemaField[] }[] = [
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

    it.each([
        ['general', 'sliders-horizontal'],
        ['identifiers', 'scan-barcode'],
        ['taxonomy', 'folder-tree'],
        ['attributes', 'list-checks'],
        ['dimensions', 'ruler'],
        ['appearance', 'palette'],
    ])('renders a distinct icon for the %s section', async (key, icon) => {
        const html = await renderForm({}, false, [
            { key, errorKeys: [], fields: [] },
            { key: 'configuration', errorKeys: [], fields: [] },
        ]);
        expect(html).toContain(`lucide-${icon}`);
        expect(html).not.toContain('lucide-circle-question-mark');
    });

    function field(overrides: Partial<SchemaField> = {}): SchemaField {
        return {
            key: 'material',
            component: 'input',
            label: 'Material',
            order: 0,
            required: true,
            readOnly: false,
            disabled: false,
            translatable: false,
            group: 'attributes',
            placeholder: null,
            description: null,
            props: {},
            options: [],
            ...overrides,
        };
    }

    it('marks required editable fields separately from validation errors', async () => {
        const sections = [
            { key: 'attributes', errorKeys: ['material'], fields: [field()] },
            ...groups,
        ];
        const html = await renderForm(
            { material: 'Required' },
            false,
            sections,
        );
        expect(html).toContain(
            'aria-label="common_ui.form_sections: attributes — common_ui.section_required_fields"',
        );
        expect(html).toMatch(
            /title="common_ui.section_required_fields"[^>]*>\*/,
        );
        expect(html).toContain('variant="error"');
    });

    it.each([{ required: false }, { readOnly: true }, { disabled: true }])(
        'does not mark optional or non-editable fields (%j)',
        async (overrides) => {
            const html = await renderForm({}, false, [
                {
                    key: 'attributes',
                    errorKeys: ['material'],
                    fields: [field(overrides)],
                },
                ...groups,
            ]);
            expect(html).not.toContain('common_ui.section_required_fields');
        },
    );

    it('marks scoped required attributes only when applicable', async () => {
        const schema = {
            version: 1 as const,
            mode: 'create' as const,
            fields: [
                field({ props: { visibleWhenAny: { category_ids: [1] } } }),
                field({ key: 'optional', required: false }),
            ],
        };
        for (const category of [1, 2]) {
            const sections = schemaFormGroups(
                visibleSchema(schema, { category_ids: [category] }),
                'flat',
            );
            const html = await renderForm({}, false, [...sections, ...groups]);
            expect(html.includes('common_ui.section_required_fields')).toBe(
                category === 1,
            );
        }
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
