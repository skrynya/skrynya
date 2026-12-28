import { describe, expect, it } from 'vite-plus/test';
import type { FormSchema, SchemaField } from '@/types/form-schema';
import {
    validFormSchema,
    schemaValues,
    updateSchemaField,
    schemaFormGroups,
    writableSchemaValues,
    schemaFormPayload,
    schemaTranslations,
    schemaFieldErrorKey,
    schemaDimensionErrors,
    schemaNavigationErrors,
    visibleSchema,
    unhandledSchemaErrors,
} from '@/components/forms/schemaFormState';

function field(
    key: string,
    component = 'input',
    extra: Partial<SchemaField> = {},
): SchemaField {
    return {
        key,
        component,
        label: key,
        order: 0,
        required: false,
        readOnly: false,
        disabled: false,
        translatable: false,
        group: 'general',
        placeholder: null,
        description: null,
        props: {},
        options: [],
        ...extra,
    };
}
function schema(...fields: SchemaField[]): FormSchema {
    return { version: 1, mode: 'edit', fields };
}
const full = { icons: true, logos: true };

describe('schema form state', () => {
    it('groups fields from schema metadata without changing the submitted payload', () => {
        const definition = schema(
            field('icon', 'icon-picker', { group: 'appearance' }),
            field('name'),
            field('image', 'logo-picker', { group: 'appearance' }),
        );
        const groups = schemaFormGroups(definition, 'nested');
        expect(
            groups.map(({ key, fields, errorKeys }) => ({
                key,
                fields: fields.map((f) => f.key),
                errorKeys,
            })),
        ).toEqual([
            { key: 'general', fields: ['name'], errorKeys: ['values.name'] },
            {
                key: 'appearance',
                fields: ['icon', 'image'],
                errorKeys: ['values.icon', 'values.image'],
            },
        ]);
        expect(
            schemaFormPayload(
                definition,
                { name: 'Home', icon: 'house', image: 'keep' },
                'nested',
                [],
                {},
            ),
        ).toEqual({
            values: { name: 'Home', icon: 'house', image: 'keep' },
        });
    });

    it('changes the quantity step from unit policy and serial requirements without rounding the draft', () => {
        const definition = schema(
            field('quantity', 'number', {
                props: {
                    step: 0.0001,
                    stepOverrides: [
                        { when: { item_type_id: [3] }, step: 1 },
                        { when: { unit_id: [1] }, step: 1 },
                        {
                            when: { unit_id: [null], item_type_id: [2] },
                            step: 1,
                        },
                    ],
                },
            }),
        );
        const step = (unit_id: string | null, item_type_id: string | null) => {
            const values = { unit_id, item_type_id, quantity: '0.3' };
            const resolved = visibleSchema(definition, values)!;
            expect(values.quantity).toBe('0.3');
            return (resolved.fields[0]!.props as Record<string, unknown>).step;
        };
        expect(step('1', null)).toBe(1);
        expect(step('2', '2')).toBe(0.0001);
        expect(step('2', '3')).toBe(1);
        expect(step(null, '2')).toBe(1);
    });

    it('hides unavailable choices while preserving an already selected legacy value', () => {
        const definition = schema(
            field('item_type_id', 'select', {
                props: { hideDisabledOptions: true },
                options: [
                    { value: 1, label: 'Common', disabled: false },
                    { value: 2, label: 'Bundle', disabled: true },
                    { value: 3, label: 'Inactive', disabled: true },
                ],
            }),
        );
        const choices = (value: string | null) =>
            visibleSchema(definition, {
                item_type_id: value,
            })?.fields[0]?.options.map(({ value }) => value);
        expect(choices(null)).toEqual([1]);
        expect(choices('2')).toEqual([1, 2]);
        expect(choices('1')).toEqual([1]);
        expect(definition.fields[0]?.options).toHaveLength(3);
    });

    it('supports organization component types only with the necessary picker context', () => {
        const definition = schema(
            field('name'),
            field('description', 'textarea'),
            field('icon', 'icon-picker'),
            field('accent_color', 'accent-color'),
            field('logo', 'logo-picker'),
        );
        expect(validFormSchema(definition, 'edit', full)).toBe(true);
        expect(validFormSchema(definition, 'create', full)).toBe(false);
        expect(
            validFormSchema(definition, 'edit', { icons: false, logos: true }),
        ).toBe(false);
        expect(
            validFormSchema(definition, 'edit', { icons: true, logos: false }),
        ).toBe(false);
        expect(
            validFormSchema(schema(field('x', 'unknown')), 'edit', full),
        ).toBe(false);
        expect(
            validFormSchema(schema(field('x'), field('x')), 'edit', full),
        ).toBe(false);
        expect(validFormSchema(null, 'edit', full)).toBe(false);
    });

    it('hydrates only declared values and submits only writable fields', () => {
        const definition = schema(
            field('name'),
            field('accent_color', 'accent-color'),
            field('logo', 'logo-picker'),
            field('locked', 'input', { readOnly: true }),
            field('disabled', 'input', { disabled: true }),
        );
        const input = {
            name: '',
            accent_color: null,
            logo: '',
            locked: 'keep',
            disabled: 'keep',
            private: 'no',
        };
        expect(schemaValues(definition, input)).toEqual({
            name: '',
            accent_color: null,
            logo: '',
            locked: 'keep',
            disabled: 'keep',
        });
        expect(writableSchemaValues(definition, input)).toEqual({
            name: '',
            accent_color: null,
            logo: '',
        });
        expect(schemaValues(schema(field('absent')), input)).toEqual({
            absent: null,
        });
    });
});

describe('schema form payload modes', () => {
    const fields = [
        { locale: 'uk', key: 'name', label: 'Name', max: 255 },
        { locale: 'en', key: 'name', label: 'Name', max: 255 },
    ];
    const definition = schema(
        field('name'),
        field('locked', 'input', { readOnly: true }),
    );
    const translations = {
        uk: { name: null, extra: 'excluded' },
        fr: { name: 'excluded' },
    };

    it('preserves flat organization payloads and nested reference payloads without undeclared values', () => {
        const values = {
            name: 'Example',
            locked: 'original',
            ignored: 'excluded',
        };
        expect(schemaFormPayload(definition, values, 'flat', [], {})).toEqual({
            name: 'Example',
        });
        expect(
            schemaFormPayload(
                definition,
                values,
                'nested',
                fields,
                translations,
            ),
        ).toEqual({
            values: { name: 'Example' },
            translations: { uk: { name: null } },
        });
        expect(
            schemaFormPayload(definition, values, 'nested', [], translations),
        ).toEqual({
            values: { name: 'Example' },
        });
        expect(
            schemaFormPayload(definition, values, 'flat', fields, translations),
        ).toEqual({
            name: 'Example',
            translations: { uk: { name: null } },
        });
        expect(schemaTranslations(fields, translations)).toEqual({
            uk: { name: null },
        });
    });

    it('maps field validation errors for both payloads and retains root errors', () => {
        expect(schemaFieldErrorKey('name', 'flat')).toBe('name');
        expect(schemaFieldErrorKey('name', 'nested')).toBe('values.name');
        expect(
            unhandledSchemaErrors(
                {
                    'values.name': 'invalid',
                    'translations.uk.name': 'invalid',
                    'translations.uk': 'invalid locale',
                    values: 'invalid values',
                },
                definition,
                'nested',
                fields,
            ),
        ).toEqual({
            'translations.uk': 'invalid locale',
            values: 'invalid values',
        });
    });
});

it('passes one nested dimension object and associates axis errors with its schema field', () => {
    const definition = schema(
        field('dimension', 'dimension', { group: 'dimensions' }),
    );
    const dimension = { width: '12.5', length: null, height: '2', unit: 'cm' };
    expect(
        validFormSchema(definition, 'edit', { icons: false, logos: false }),
    ).toBe(true);
    expect(
        schemaFormPayload(definition, { dimension }, 'flat', [], {}),
    ).toEqual({ dimension });
    expect(
        schemaFormPayload(definition, { dimension }, 'nested', [], {}),
    ).toEqual({ values: { dimension } });
    const errors = {
        'values.dimension.width': 'invalid width',
        'values.dimension.unit': 'invalid unit',
        'values.dimension.unexpected': 'unexpected',
    };
    expect(schemaDimensionErrors(errors, 'dimension', 'nested')).toEqual({
        width: 'invalid width',
        unit: 'invalid unit',
    });
    expect(unhandledSchemaErrors(errors, definition, 'nested', [])).toEqual({
        'values.dimension.unexpected': 'unexpected',
    });
});

it('submits only visible type-specific fields and routes choice translations to the locale tab', () => {
    const definition = schema(
        field('type', 'select'),
        field('options', 'attribute-options', {
            group: 'configuration',
            props: {
                visibleWhen: {
                    field: 'type',
                    values: ['select', 'multi_select'],
                },
            },
        }),
        field('min', 'input', {
            group: 'configuration',
            props: { visibleWhen: { field: 'type', values: ['number'] } },
        }),
    );
    const options = [
        {
            value: 'Red',
            icon: 'palette',
            color: null,
            translations: { uk: 'Червоний' },
        },
    ];
    const values = { type: 'select', options, min: '0' };
    expect(
        visibleSchema(definition, values)?.fields.map(({ key }) => key),
    ).toEqual(['type', 'options']);
    expect(schemaFormPayload(definition, values, 'flat', [], {})).toEqual({
        type: 'select',
        options,
    });
    expect(
        schemaFormPayload(
            definition,
            { ...values, type: 'number' },
            'flat',
            [],
            {},
        ),
    ).toEqual({ type: 'number', min: '0' });
    expect(
        schemaNavigationErrors(
            {
                'options.0.translations.uk': 'Invalid translation',
                'options.0.value': 'Invalid option',
            },
            definition,
            'flat',
        ),
    ).toEqual({
        'translations.uk.options.0': 'Invalid translation',
        'options.0.value': 'Invalid option',
    });
});

it('filters brands by category dependencies, preserves legacy assignments on opening and clears only incompatible changes', () => {
    const definition = schema(
        field('category_ids', 'multi-select'),
        field('brand_id', 'select', {
            options: [10, 20, 30, 40].map((value) => ({
                value,
                label: String(value),
                disabled: false,
            })),
            props: {
                optionAvailability: {
                    field: 'category_ids',
                    byValue: { 1: [10, 20], 2: [20, 30], 3: [] },
                    emptyPlaceholder: 'Choose a category',
                    unavailablePlaceholder: 'No matches',
                    invalidDescription: 'Legacy',
                },
            },
        }),
        field('tag_ids', 'multi-select'),
    );
    function options(values: Parameters<typeof visibleSchema>[1]) {
        return visibleSchema(definition, values)!.fields[1]!;
    }
    expect(options({ category_ids: [], brand_id: null }).options).toEqual([]);
    expect(options({ category_ids: [], brand_id: null }).placeholder).toBe(
        'Choose a category',
    );
    expect(options({ category_ids: [3], brand_id: null }).placeholder).toBe(
        'No matches',
    );
    expect(
        options({ category_ids: ['1', 2], brand_id: null }).options.map(
            ({ value }) => value,
        ),
    ).toEqual([10, 20, 30]);
    const legacy = { category_ids: [1], brand_id: 40 };
    expect(options(legacy).options.at(-1)).toMatchObject({
        value: 40,
        disabled: true,
    });
    expect(options(legacy).description).toBe('Legacy');
    expect(updateSchemaField(definition, legacy, 'tag_ids', [2]).brand_id).toBe(
        40,
    );
    expect(
        updateSchemaField(definition, legacy, 'category_ids', ['1']).brand_id,
    ).toBe(40);
    expect(
        updateSchemaField(definition, legacy, 'category_ids', [2]).brand_id,
    ).toBeNull();
    expect(
        updateSchemaField(
            definition,
            { category_ids: [1], brand_id: 20 },
            'category_ids',
            [2],
        ).brand_id,
    ).toBe(20);
    const cleared = updateSchemaField(
        definition,
        { category_ids: [1], brand_id: 10 },
        'category_ids',
        [],
    );
    expect(
        schemaFormPayload(definition, cleared, 'flat', [], {}),
    ).toMatchObject({ brand_id: null, category_ids: [] });
});
