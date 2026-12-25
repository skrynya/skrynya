import { describe, expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import AttributeDefaultField from '@/components/forms/AttributeDefaultField.vue';
import type { SchemaField } from '@/types/form-schema';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: { translations: {} } }),
}));

// The closed Reka select does not render its options during SSR. Inspect the
// schema passed to the shared select renderer rather than a hidden portal.
vi.mock('@/components/forms/SchemaSelectField.vue', () => ({
    default: {
        props: ['field'],
        setup: (props: { field: SchemaField }) => () =>
            h(
                'div',
                { role: 'combobox' },
                props.field.options.map((option) => option.label),
            ),
    },
}));

const field: SchemaField = {
    key: 'default_value',
    component: 'attribute-default',
    label: 'Default value',
    order: 0,
    required: false,
    readOnly: false,
    disabled: false,
    translatable: false,
    group: 'configuration',
    placeholder: null,
    description: null,
    props: {
        currencyOptions: [
            { value: 'UAH', label: 'Hryvnia (UAH)', disabled: false },
        ],
    },
    options: [{ value: 'UA', label: 'Ukraine', disabled: false }],
};
function render(type: string, modelValue: string | null) {
    return renderToString(
        createSSRApp({
            render: () =>
                h(AttributeDefaultField, {
                    id: 'default',
                    field,
                    values: { type },
                    modelValue,
                }),
        }),
    );
}

describe('typed attribute default fields', () => {
    it('renders a color picker and optional HEX default value', async () => {
        const html = await render('color', '#112233');
        expect(html).toContain('type="color"');
        expect(html).toContain('#112233');
        expect(html).toContain('custom_attribute.clear');
        expect(await render('color', null)).not.toContain(
            'custom_attribute.clear',
        );
    });

    it('uses currency options instead of the country catalog', async () => {
        const html = await render('currency', 'UAH');
        expect(html).toContain('role="combobox"');
        expect(html).toContain('Hryvnia (UAH)');
        expect(html).not.toContain('Ukraine');
        expect(await render('country', 'UA')).toContain('Ukraine');
    });
});
