import { describe, expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import SchemaSelectField from '@/components/forms/SchemaSelectField.vue';
import SchemaMultiSelectField from '@/components/forms/SchemaMultiSelectField.vue';
import type { SchemaField } from '@/types/form-schema';
import { schemaOptionMatches } from '@/components/forms/useSchemaOptionAvatars';

vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));
vi.mock('@/components/CountryFlag.vue', () => ({
    default: {
        props: ['code'],
        setup: (props: { code: string }) => () =>
            h('span', { 'data-flag': props.code }),
    },
}));

function field(
    component: 'select' | 'multi-select',
    fallback: string,
): SchemaField {
    return {
        key: 'reference',
        component,
        label: 'Reference',
        order: 0,
        required: false,
        readOnly: false,
        disabled: false,
        translatable: false,
        group: 'taxonomy',
        placeholder: null,
        description: null,
        props: {
            optionAvatarFallback: fallback,
            optionAvatars: [{ value: 1, icon: 'house' }],
        },
        options: [{ value: 1, label: 'Example', disabled: false }],
    };
}

function render(
    component: 'select' | 'multi-select',
    fallback: string,
    selected: boolean,
    error?: string,
) {
    const schema = field(component, fallback);
    return renderToString(
        createSSRApp({
            render: () =>
                component === 'select'
                    ? h(SchemaSelectField, {
                          id: 'reference',
                          field: schema,
                          modelValue: selected ? 1 : null,
                          error,
                      })
                    : h(SchemaMultiSelectField, {
                          id: 'reference',
                          field: schema,
                          modelValue: selected ? [1] : [],
                          error,
                      }),
        }),
    );
}

describe('schema reference picker presentation', () => {
    it.each([
        ['select', 'bookmark'],
        ['select', 'globe'],
        ['multi-select', 'folder'],
        ['multi-select', 'tag'],
    ] as const)(
        'renders %s with the %s placeholder icon and shared field styling',
        async (component, fallback) => {
            const html = await render(component, fallback, false, 'Invalid');
            expect(html).toContain(`lucide-${fallback}`);
            expect(html).toContain('lucide-chevron-down');
            expect(html).toContain('common_ui.choose');
            expect(html).toContain('size-6 rounded-md');
            expect(html).toContain('bg-[var(--field-surface)]');
            expect(html).toContain('data-[size=default]:h-10');
            expect(html).toContain('aria-invalid="true"');
            expect(html).toContain('aria-describedby="reference-error"');
        },
    );

    it('preserves a selected single-reference label and its own icon', async () => {
        const html = await render('select', 'globe', true);
        expect(html).toContain('Example');
        expect(html).toContain('lucide-house');
    });
    it('renders the provided country flag rather than the generic globe for a selected country', async () => {
        const schema = field('select', 'globe');
        schema.props = {
            optionAvatarFallback: 'globe',
            optionAvatars: [{ value: 1, flag: 'UA' }],
        };
        const html = await renderToString(
            createSSRApp({
                render: () =>
                    h(SchemaSelectField, {
                        id: 'country',
                        field: schema,
                        modelValue: 1,
                    }),
            }),
        );
        expect(html).toContain('data-flag="UA"');
        expect(html).not.toContain('lucide-globe');
    });
    it('uses the searchable popover for long reference lists and retains selected flags', async () => {
        const schema = field('select', 'globe');
        schema.props = {
            searchable: true,
            optionAvatarFallback: 'globe',
            optionAvatars: [{ value: 1, flag: 'UA' }],
        };
        const html = await renderToString(
            createSSRApp({
                render: () =>
                    h(SchemaSelectField, {
                        id: 'country',
                        field: schema,
                        modelValue: 1,
                    }),
            }),
        );
        expect(html).toContain('aria-haspopup="dialog"');
        expect(html).toContain('data-flag="UA"');
        expect(html).toContain('Example');
        expect(html).not.toContain('data-slot="select-trigger"');
    });

    it('matches localized labels and country codes without case sensitivity', () => {
        const option = { value: 1, label: 'Україна', disabled: false };
        expect(schemaOptionMatches(option, ' УКРАЇН ')).toBe(true);
        expect(schemaOptionMatches(option, 'ua', 'UA')).toBe(true);
        expect(schemaOptionMatches(option, 'poland', 'UA')).toBe(false);
    });

    it('preserves selected chips for multiple references', async () => {
        const html = await render('multi-select', 'tag', true);
        expect(html).toContain('Example');
        expect(html).toContain('lucide-house');
    });
});
