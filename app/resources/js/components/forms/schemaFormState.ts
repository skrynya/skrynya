import type {
    FormSchema,
    SchemaField,
    SchemaValues,
} from '@/types/form-schema';
import { supportsSchemaField } from '@/types/form-schema';
import type { TranslationField, TranslationValues } from '@/types/translations';

export type SchemaPayloadMode = 'flat' | 'nested';

export function validFormSchema(
    schema: FormSchema | null,
    mode: FormSchema['mode'],
    capabilities: { icons: boolean; logos: boolean },
): schema is FormSchema {
    return (
        schema?.version === 1 &&
        schema.mode === mode &&
        schema.fields.length > 0 &&
        new Set(schema.fields.map(({ key }) => key)).size ===
            schema.fields.length &&
        schema.fields.every(
            (field) =>
                supportsSchemaField(field, { logos: capabilities.logos }) &&
                (field.component !== 'icon-picker' || capabilities.icons),
        )
    );
}

function pickValues(fields: SchemaField[], values: SchemaValues): SchemaValues {
    return Object.fromEntries(
        fields.map(({ key }) => [
            key,
            Object.hasOwn(values, key) ? (values[key] ?? null) : null,
        ]),
    );
}

export function schemaValues(
    schema: FormSchema | null,
    values: SchemaValues,
): SchemaValues {
    return pickValues(schema?.fields ?? [], values);
}

export function writableSchemaValues(
    schema: FormSchema | null,
    values: SchemaValues,
): SchemaValues {
    return pickValues(
        (schema?.fields ?? []).filter(
            (field) => !field.disabled && !field.readOnly,
        ),
        values,
    );
}

export function schemaTranslations(
    fields: TranslationField[],
    values: TranslationValues,
): TranslationValues {
    const result: TranslationValues = {};
    for (const { locale, key } of fields) {
        if (
            !Object.hasOwn(values, locale) ||
            !Object.hasOwn(values[locale] ?? {}, key)
        )
            continue;
        result[locale] = {
            ...result[locale],
            [key]: values[locale]![key] ?? null,
        };
    }
    return result;
}

export function schemaFormPayload(
    schema: FormSchema | null,
    values: SchemaValues,
    mode: SchemaPayloadMode,
    translationFields: TranslationField[],
    translations: TranslationValues,
) {
    const writable = writableSchemaValues(schema, values);
    const localized = schemaTranslations(translationFields, translations);
    if (mode === 'flat')
        return {
            ...writable,
            ...(Object.keys(localized).length
                ? { translations: localized }
                : {}),
        };
    return {
        values: writable,
        ...(Object.keys(localized).length ? { translations: localized } : {}),
    };
}

export function schemaFieldErrorKey(
    key: string,
    mode: SchemaPayloadMode,
): string {
    return mode === 'nested' ? 'values.' + key : key;
}

export function unhandledSchemaErrors(
    errors: Record<string, string>,
    schema: FormSchema | null,
    mode: SchemaPayloadMode,
    translationFields: TranslationField[],
): Record<string, string> {
    const handled = new Set([
        ...(schema?.fields ?? []).map(({ key }) =>
            schemaFieldErrorKey(key, mode),
        ),
        ...translationFields.map(
            ({ locale, key }) => 'translations.' + locale + '.' + key,
        ),
    ]);
    return Object.fromEntries(
        Object.entries(errors).filter(([key]) => !handled.has(key)),
    );
}

export function schemaFormGroups(
    schema: FormSchema | null,
    mode: SchemaPayloadMode,
) {
    const groups = new Map<
        string,
        { key: string; fields: SchemaField[]; errorKeys: string[] }
    >();
    for (const field of schema?.fields ?? []) {
        const key = field.group || 'general';
        const group = groups.get(key) ?? { key, fields: [], errorKeys: [] };
        group.fields.push(field);
        group.errorKeys.push(schemaFieldErrorKey(field.key, mode));
        groups.set(key, group);
    }
    const general = groups.get('general');
    return [
        ...(general ? [general] : []),
        ...[...groups.values()].filter(({ key }) => key !== 'general'),
    ];
}
