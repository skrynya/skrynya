import { expect, it } from 'vite-plus/test';
import { additionalInformationSchema } from '@/components/items/itemAdditionalInformation';
import {
    schemaFormPayload,
    schemaValues,
    visibleSchema,
} from '@/components/forms/schemaFormState';
import type {
    FormSchema,
    SchemaField,
    SchemaValues,
} from '@/types/form-schema';

function field(key: string, extra: Partial<SchemaField> = {}): SchemaField {
    return {
        key,
        label: key,
        component: 'input',
        order: 10,
        group: 'general',
        required: false,
        readOnly: false,
        disabled: false,
        translatable: false,
        placeholder: null,
        description: null,
        props: {},
        options: [],
        ...extra,
    };
}

it('offers only applicable missing information and submits only changes', () => {
    const schema: FormSchema = {
        version: 1,
        mode: 'edit',
        fields: [
            field('name'),
            field('item_type_id'),
            field('total_quantity'),
            field('description'),
            field('ean'),
            field('brand_id', { component: 'select', options: [] }),
            field('category_ids', { component: 'multi-select' }),
            field('dimension', { component: 'dimension' }),
            field('attribute__weight', {
                group: 'attributes',
                component: 'number',
                props: { visibleWhenAny: { category_ids: [55] }, min: 1 },
            }),
            field('attribute__hidden', {
                group: 'attributes',
                props: { visibleWhenAny: { category_ids: [99] } },
            }),
            field('attribute__waterproof', { group: 'attributes' }),
            field('attribute__count', { group: 'attributes' }),
            field('attribute__disabled', {
                group: 'attributes',
                disabled: true,
            }),
        ],
    };
    const record: SchemaValues = {
        name: 'Tool',
        total_quantity: 5,
        category_ids: [55],
        description: 'Existing',
        dimension: null,
        attribute__waterproof: false,
        attribute__count: 0,
    };
    const projected = additionalInformationSchema(schema, record);
    expect(projected?.fields.map((f) => f.key)).toEqual([
        'attribute__weight',
        'ean',
        'dimension',
    ]);
    expect(projected?.fields[0]?.props).toEqual({ min: 1 });
    const initial = schemaValues(projected, record);
    expect(visibleSchema(projected, initial)?.fields).toHaveLength(3);
    expect(
        schemaFormPayload(projected, initial, 'flat', [], {}, initial),
    ).toEqual({});
    expect(
        schemaFormPayload(
            projected,
            { ...initial, attribute__weight: 2.5 },
            'flat',
            [],
            {},
            initial,
        ),
    ).toEqual({ attribute__weight: 2.5 });
    expect(additionalInformationSchema(schema, undefined)).toBeNull();
});

it('hides the action when no applicable missing information exists', () => {
    const schema: FormSchema = {
        version: 1,
        mode: 'edit',
        fields: [
            field('name'),
            field('description'),
            field('attribute__number', { group: 'attributes' }),
        ],
    };
    expect(
        additionalInformationSchema(schema, {
            name: 'Existing',
            description: 'Filled',
            attribute__number: 0,
        }),
    ).toBeNull();
});

it('retains brands filtered by the existing categories in the additional information dialog', () => {
    const schema: FormSchema = {
        version: 1,
        mode: 'edit',
        fields: [
            field('category_ids', { component: 'multi-select' }),
            field('brand_id', {
                component: 'select',
                options: [1, 2].map((value) => ({
                    value,
                    label: String(value),
                    disabled: false,
                })),
                props: {
                    optionAvailability: {
                        field: 'category_ids',
                        byValue: { 55: [2] },
                    },
                },
            }),
        ],
    };
    const projected = additionalInformationSchema(schema, {
        category_ids: [55],
        brand_id: null,
    });
    expect(projected?.fields).toHaveLength(1);
    expect(
        visibleSchema(projected, { brand_id: null })?.fields[0]?.options.map(
            ({ value }) => value,
        ),
    ).toEqual([2]);
});
