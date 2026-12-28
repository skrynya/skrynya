import { visibleSchema } from '@/components/forms/schemaFormState';
import type { FormSchema, SchemaValues } from '@/types/form-schema';

const informationFields = new Set([
    'description',
    'ean',
    'batch_number',
    'expires_at',
    'brand_id',
    'country_id',
    'dimension',
]);

/** Project the existing edit schema to currently applicable, unfilled information. */
export function additionalInformationSchema(
    schema: FormSchema | null,
    values?: SchemaValues,
): FormSchema | null {
    if (!schema || !values) return null;
    const fields = (visibleSchema(schema, values)?.fields ?? [])
        .filter((field) => {
            if (
                field.disabled ||
                field.readOnly ||
                !(
                    field.group === 'attributes' ||
                    informationFields.has(field.key)
                )
            )
                return false;
            const value = values[field.key];
            if (
                value != null &&
                value !== '' &&
                !(Array.isArray(value) && value.length === 0)
            )
                return false;
            if (
                ['select', 'multi-select'].includes(field.component) &&
                !field.options.some((option) => !option.disabled)
            )
                return false;
            return true;
        })
        .sort(
            (a, b) =>
                Number(b.group === 'attributes') -
                    Number(a.group === 'attributes') || a.order - b.order,
        )
        .map((field) => {
            const props = Array.isArray(field.props) ? {} : { ...field.props };
            // Dependencies such as item type and categories are fixed by the
            // full record; applicability was resolved above before projecting.
            delete props.visibleWhen;
            delete props.visibleWhenAny;
            delete props.hiddenWhenAny;
            delete props.stepOverrides;
            delete props.optionAvailability;
            return { ...field, group: 'general', props };
        });
    return fields.length ? { ...schema, fields } : null;
}
