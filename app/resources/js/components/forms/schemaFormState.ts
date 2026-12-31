import type {
    FormSchema,
    SchemaField,
    SchemaValue,
    SchemaValues,
} from '@/types/form-schema';
import { supportsSchemaField } from '@/types/form-schema';
import { dimensionKeys } from '@/types/measurements';
import { validateDimension } from './dimensionEditor';
import {
    resolveDependentOptions,
    resetUnavailableSelection,
} from './schemaOptionAvailability';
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

function matchesScalarOption(candidate: unknown, value: unknown): boolean {
    const scalar = (entry: unknown): string | null => {
        if (entry == null) return '';
        if (
            typeof entry === 'string' ||
            typeof entry === 'number' ||
            typeof entry === 'boolean'
        )
            return String(entry);
        return null;
    };
    const expected = scalar(candidate);
    return expected !== null && expected === scalar(value);
}

function resolveFieldStep(
    field: SchemaField,
    values: SchemaValues,
): SchemaField {
    if (Array.isArray(field.props) || !Array.isArray(field.props.stepOverrides))
        return field;
    const rule = field.props.stepOverrides.find(
        (rule) =>
            rule &&
            typeof rule === 'object' &&
            typeof rule.step === 'number' &&
            rule.when &&
            typeof rule.when === 'object' &&
            Object.entries(rule.when).every(
                ([key, candidates]) =>
                    Array.isArray(candidates) &&
                    candidates.some((candidate) =>
                        matchesScalarOption(candidate, values[key]),
                    ),
            ),
    );
    return rule
        ? { ...field, props: { ...field.props, step: rule.step } }
        : field;
}

function resolveFieldOptions(
    field: SchemaField,
    values: SchemaValues,
): SchemaField {
    if (Array.isArray(field.props) || field.props.hideDisabledOptions !== true)
        return field;
    const value = values[field.key];
    const selected = new Set(
        (Array.isArray(value) ? value : [value]).map(String),
    );
    return {
        ...field,
        options: field.options.filter(
            (option) => !option.disabled || selected.has(String(option.value)),
        ),
    };
}

export function visibleSchema(
    schema: FormSchema | null,
    values: SchemaValues,
): FormSchema | null {
    if (!schema) return null;
    return {
        ...schema,
        fields: schema.fields
            .filter((field) => {
                const hidden = Array.isArray(field.props)
                    ? null
                    : field.props.hiddenWhenAny;
                if (
                    hidden &&
                    typeof hidden === 'object' &&
                    !Array.isArray(hidden) &&
                    Object.entries(hidden).some(
                        ([key, candidates]) =>
                            Array.isArray(candidates) &&
                            candidates.some((candidate) =>
                                matchesScalarOption(candidate, values[key]),
                            ),
                    )
                )
                    return false;
                const any = Array.isArray(field.props)
                    ? null
                    : field.props.visibleWhenAny;
                if (any && typeof any === 'object' && !Array.isArray(any)) {
                    if (
                        !Object.entries(any).some(([key, ids]) => {
                            if (!Array.isArray(ids)) return false;
                            const value = values[key];
                            const selected = Array.isArray(value)
                                ? value
                                : [value];
                            return selected.some((id) =>
                                ids.some(
                                    (candidate) =>
                                        id != null &&
                                        candidate != null &&
                                        matchesScalarOption(candidate, id),
                                ),
                            );
                        })
                    )
                        return false;
                }
                const condition = Array.isArray(field.props)
                    ? null
                    : field.props.visibleWhen;
                if (
                    !condition ||
                    typeof condition !== 'object' ||
                    !('field' in condition) ||
                    !('values' in condition)
                )
                    return true;
                return (
                    typeof condition.field === 'string' &&
                    Array.isArray(condition.values) &&
                    condition.values.includes(values[condition.field])
                );
            })
            .map((field) =>
                resolveFieldOptions(
                    resolveDependentOptions(
                        resolveFieldStep(field, values),
                        values,
                    ),
                    values,
                ),
            ),
    };
}

export function updateSchemaField(
    schema: FormSchema | null,
    values: SchemaValues,
    key: string,
    value: SchemaValue,
): SchemaValues {
    const next = { ...values, [key]: value };
    for (const field of schema?.fields ?? []) {
        if (
            (value !== values[key] &&
                !Array.isArray(field.props) &&
                field.props.resetOnChange === key) ||
            resetUnavailableSelection(field, values, next, key)
        )
            next[field.key] = null;
    }
    return next;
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
        (visibleSchema(schema, values)?.fields ?? []).filter(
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
    previousValues?: SchemaValues,
) {
    const allWritable = writableSchemaValues(schema, values);
    const writable =
        previousValues === undefined
            ? allWritable
            : Object.fromEntries(
                  Object.entries(allWritable).filter(
                      ([key, value]) =>
                          JSON.stringify(value) !==
                          JSON.stringify(previousValues[key] ?? null),
                  ),
              );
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

/** Validate even hidden panels; a native disabled fieldset cannot do this. */
export function schemaDimensionValidation(
    schema: FormSchema | null,
    values: SchemaValues,
    mode: SchemaPayloadMode,
    translate: Parameters<typeof validateDimension>[2],
): Record<string, string> {
    const errors: Record<string, string> = {};
    for (const field of schema?.fields ?? []) {
        if (field.component !== 'dimension' || field.disabled || field.readOnly)
            continue;
        const value = values[field.key] ?? null;
        const root = schemaFieldErrorKey(field.key, mode);
        if (
            typeof value !== 'object' ||
            Array.isArray(value) ||
            (value !== null && !('unit' in value))
        ) {
            errors[root] = translate('measurements.invalid_number');
            continue;
        }
        const config = Array.isArray(field.props) ? {} : field.props;
        const issues = validateDimension(
            value,
            {
                min: typeof config.min === 'number' ? config.min : undefined,
                max: typeof config.max === 'number' ? config.max : undefined,
                precision:
                    typeof config.precision === 'number'
                        ? config.precision
                        : undefined,
                units: field.options
                    .filter((option) => !option.disabled)
                    .map((option) => String(option.value)),
            },
            translate,
        );
        for (const [key, message] of Object.entries(issues)) {
            if (message) errors[root + '.' + key] = message;
        }
    }
    return errors;
}

/** Route errors for translated option labels to the shared locale tab. */
export function schemaNavigationErrors(
    errors: Record<string, string>,
    schema: FormSchema | null,
    mode: SchemaPayloadMode,
): Record<string, string> {
    return Object.fromEntries(
        Object.entries(errors).map(([key, message]) => {
            for (const field of schema?.fields ?? []) {
                if (field.component !== 'attribute-options') continue;
                const prefix = schemaFieldErrorKey(field.key, mode) + '.';
                if (!key.startsWith(prefix)) continue;
                const match = key
                    .slice(prefix.length)
                    .match(/^(\d+)\.translations\.([^.]*)$/);
                if (match)
                    return [
                        'translations.' +
                            match[2] +
                            '.' +
                            field.key +
                            '.' +
                            match[1],
                        message,
                    ];
            }
            return [key, message];
        }),
    );
}

export function schemaNestedErrors(
    errors: Record<string, string>,
    key: string,
    mode: SchemaPayloadMode,
): Record<string, string> {
    const prefix = schemaFieldErrorKey(key, mode) + '.';
    return Object.fromEntries(
        Object.entries(errors)
            .filter(([path]) => path.startsWith(prefix))
            .map(([path, message]) => [path.slice(prefix.length), message]),
    );
}

export function schemaDimensionErrors(
    errors: Record<string, string>,
    key: string,
    mode: SchemaPayloadMode,
): Record<string, string> {
    const prefix = schemaFieldErrorKey(key, mode) + '.';
    return Object.fromEntries(
        dimensionKeys.flatMap((part) =>
            errors[prefix + part] ? [[part, errors[prefix + part]!]] : [],
        ),
    );
}

export function unhandledSchemaErrors(
    errors: Record<string, string>,
    schema: FormSchema | null,
    mode: SchemaPayloadMode,
    translationFields: TranslationField[],
): Record<string, string> {
    const handled = new Set([
        ...(schema?.fields ?? []).flatMap(({ key, component }) => {
            const root = schemaFieldErrorKey(key, mode);
            return component === 'dimension'
                ? [root, ...dimensionKeys.map((part) => root + '.' + part)]
                : [root];
        }),
        ...translationFields.map(
            ({ locale, key }) => 'translations.' + locale + '.' + key,
        ),
    ]);
    return Object.fromEntries(
        Object.entries(errors).filter(
            ([key]) =>
                !handled.has(key) &&
                !(schema?.fields ?? []).some(
                    (field) =>
                        ['attribute-options', 'multi-select', 'theme'].includes(
                            field.component,
                        ) &&
                        key.startsWith(
                            schemaFieldErrorKey(field.key, mode) + '.',
                        ),
                ),
        ),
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
