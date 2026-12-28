import { expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h, ref } from 'vue';
import { renderToString } from 'vue/server-renderer';
import SchemaFormSections from '@/components/forms/SchemaFormSections.vue';
import type { SchemaField } from '@/types/form-schema';

vi.mock('@/composables/useTranslation', () => ({
    __: (key: string) => key,
    useTranslation: () => ({
        __: (key: string) => key,
        currentLocale: ref('en'),
        availableLocales: ref([
            { code: 'en', label: 'English' },
            { code: 'uk', label: 'Українська' },
        ]),
    }),
}));
vi.mock('@/components/LanguagePicker.vue', () => ({
    default: { render: () => h('div') },
}));
vi.mock('@/components/forms/SchemaFieldRenderer.vue', () => ({
    default: {
        props: [
            'id',
            'error',
            'nestedErrors',
            'dimensionErrors',
            'mediaPreview',
        ],
        setup:
            (props: {
                id: string;
                error?: string;
                nestedErrors?: Record<string, string>;
                dimensionErrors?: Record<string, string>;
                mediaPreview?: string;
            }) =>
            () =>
                h('div', {
                    id: props.id,
                    'data-error': props.error,
                    'data-dimension-error': props.dimensionErrors?.width,
                    'data-option-error':
                        props.nestedErrors?.['0.translations.uk'],
                    'data-preview': props.mediaPreview,
                }),
    },
}));

function field(key: string, component: string, group = 'general'): SchemaField {
    return {
        key,
        component,
        group,
        label: key,
        order: 0,
        required: false,
        readOnly: false,
        disabled: false,
        translatable: false,
        placeholder: null,
        description: null,
        props: {},
        options: [],
    };
}

it('routes nested field and option errors to the correct sections while retaining the option translation editor', async () => {
    const app = createSSRApp({
        render: () =>
            h(SchemaFormSections, {
                schema: {
                    version: 1,
                    mode: 'edit',
                    fields: [
                        field('name', 'input'),
                        field('dimension', 'dimension', 'dimensions'),
                        field('choices', 'attribute-options', 'configuration'),
                        field('image_header', 'logo-picker', 'appearance'),
                    ],
                },
                values: {
                    choices: [
                        {
                            value: 'blue',
                            icon: null,
                            color: null,
                            translations: { uk: 'Синій' },
                        },
                    ],
                },
                translations: {},
                translationFields: [
                    {
                        locale: 'en',
                        key: 'name',
                        label: 'English name',
                        max: 100,
                    },
                    { locale: 'uk', key: 'name', label: 'Назва', max: 100 },
                ],
                payloadMode: 'nested',
                errors: {
                    'values.name': 'Name required',
                    'values.dimension.width': 'Invalid width',
                    'values.choices.0.translations.uk': 'Invalid option label',
                },
                mediaPreviews: { image_header: '/cover.webp' },
                idPrefix: 'edit',
                busy: false,
                processing: false,
            }),
    });
    app.directive('focus', {});
    const html = await renderToString(app);
    expect(html).toContain('id="edit-name" data-error="Name required"');
    expect(html).toContain('data-dimension-error="Invalid width"');
    expect(html).toContain('data-option-error="Invalid option label"');
    expect(html).toContain('id="edit-image-header"');
    expect(html).toContain('data-preview="/cover.webp"');
    expect(html).toContain('aria-label="common_ui.translations"');
    expect(html).toContain('edit-choices-translations-en-0');
    expect(html).toContain('blue');
});
