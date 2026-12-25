import type { DimensionValue } from './measurements';

export type SchemaValue = string | boolean | number | DimensionValue | null;

export type SchemaField = {
    key: string;
    component: string;
    label: string;
    order: number;
    required: boolean;
    readOnly: boolean;
    disabled: boolean;
    translatable: boolean;
    group: string;
    placeholder: string | null;
    description: string | null;
    props: Record<string, unknown> | [];
    options: Array<{
        value: string | number;
        label: string;
        disabled: boolean;
    }>;
};

export type FormSchema = {
    version: 1;
    mode: 'create' | 'edit';
    fields: SchemaField[];
};

export type SchemaValues = Record<string, SchemaValue>;
export type LogoPickerLabels = {
    choose: string;
    remove: string;
    invalid: string;
};
export type FormSchemas = {
    create: FormSchema | null;
    edit: FormSchema | null;
};

export function supportsSchemaField(
    field: SchemaField,
    context: { logos?: boolean } = {},
): boolean {
    if (field.component === 'logo-picker') return context.logos === true;
    return [
        'input',
        'number',
        'textarea',
        'icon-picker',
        'switch',
        'select',
        'color',
        'accent-color',
        'dimension',
    ].includes(field.component);
}
