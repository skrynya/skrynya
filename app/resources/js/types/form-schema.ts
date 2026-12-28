import type { DimensionValue } from './measurements';
import type { ThemeValue } from './theme';

export type ChoiceOption = {
    value: string;
    icon: string | null;
    color: string | null;
    foreground_color?: string | null;
    translations: Record<string, string | null>;
};

export type SchemaValue =
    | string
    | boolean
    | number
    | DimensionValue
    | ThemeValue
    | (string | number)[]
    | ChoiceOption[]
    | null;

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
        'theme',
        'dimension',
        'multi-select',
        'attribute-options',
        'attribute-default',
    ].includes(field.component);
}
