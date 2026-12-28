import { describe, expect, it, vi } from 'vite-plus/test';
import { effectScope, nextTick, reactive, ref } from 'vue';
import { useSchemaFormDialog } from '@/components/forms/useSchemaFormDialog';
import type {
    FormSchema,
    SchemaField,
    SchemaValues,
} from '@/types/form-schema';
import type { TranslationValues } from '@/types/translations';

type FormData = { values: SchemaValues; translations: TranslationValues };
vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));
vi.mock('@inertiajs/vue3', () => ({
    useForm: (data: FormData) => {
        let transform: (data: FormData) => unknown;
        const form = reactive({
            ...data,
            errors: {} as Record<string, string>,
            processing: false,
            clearErrors() {
                this.errors = {};
            },
            transform(callback: typeof transform) {
                transform = callback;
                return this;
            },
            submit: vi.fn(),
        });
        form.submit.mockImplementation((method, url, options) => {
            sent(
                method,
                url,
                transform({
                    values: form.values,
                    translations: form.translations,
                }),
                options,
            );
        });
        return form;
    },
}));
const sent = vi.fn();

function field(key: string, extra: Partial<SchemaField> = {}): SchemaField {
    return {
        key,
        component: 'input',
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

function setup(
    overrides: Partial<Parameters<typeof useSchemaFormDialog>[0]> = {},
) {
    sent.mockClear();
    const schema: FormSchema = {
        version: 1,
        mode: 'edit',
        fields: [
            field('name'),
            field('icon'),
            field('readonly', { readOnly: true }),
            field('dependent', { props: { resetOnChange: 'name' } }),
            field('dimension', {
                component: 'dimension',
                group: 'dimensions',
                options: [{ value: 'mm', label: 'mm', disabled: false }],
            }),
        ],
    };
    const props = reactive<Parameters<typeof useSchemaFormDialog>[0]>({
        schema,
        mode: 'edit',
        initialValues: {
            name: 'Old',
            icon: 'house',
            readonly: 'keep',
            dependent: 'reset',
        },
        translationFields: [],
        initialTranslations: {},
        payloadMode: 'flat',
        url: '/item',
        method: 'patch',
        icon: 'package',
        iconField: 'icon',
        onlyChanged: true,
        extraPayload: { context: 1 },
        ...overrides,
    });
    const open = ref(false);
    const success = vi.fn();
    const scope = effectScope();
    const dialog = scope.run(() => useSchemaFormDialog(props, open, success))!;
    return { props, open, scope, dialog, success };
}

describe('schema form dialog', () => {
    it('initializes from current props, resets dependent fields and blocks submission while any field processes', async () => {
        const { props, open, scope, dialog, success } = setup();
        try {
            dialog.submit();
            expect(sent).not.toHaveBeenCalled();
            open.value = true;
            await nextTick();
            expect(dialog.headingIcon.value).toBe('house');
            expect(dialog.hasChanges.value).toBe(false);
            dialog.submit();
            expect(sent).not.toHaveBeenCalled();
            dialog.updateField('name', 'New');
            expect(dialog.form.values.dependent).toBeNull();
            dialog.processing('image', true);
            dialog.processing('cover', true);
            dialog.processing('image', false);
            expect(dialog.busy.value).toBe(true);
            dialog.submit();
            expect(sent).not.toHaveBeenCalled();
            dialog.processing('cover', false);
            dialog.submit();
            expect(sent).toHaveBeenCalledWith(
                'patch',
                '/item',
                { name: 'New', dependent: null, context: 1 },
                expect.objectContaining({ preserveScroll: true }),
            );
            expect(open.value).toBe(true);
            sent.mock.calls[0]![3].onSuccess();
            expect(success).toHaveBeenCalledTimes(1);
            expect(open.value).toBe(false);
            await nextTick();
            expect(dialog.form.values).toEqual({});
            // New opening must read updated server props, not the previous draft.
            Object.assign(props.initialValues, {
                name: 'Another',
                icon: 'box',
            });
            open.value = true;
            await nextTick();
            expect(dialog.form.values.name).toBe('Another');
            expect(dialog.headingIcon.value).toBe('box');
            expect(dialog.hasChanges.value).toBe(false);
        } finally {
            scope.stop();
        }
    });

    it('validates dimensions before sending, preserves all server errors and clears them on reopening', async () => {
        const { open, scope, dialog } = setup({ payloadMode: 'nested' });
        try {
            open.value = true;
            await nextTick();
            dialog.updateField('dimension', {
                width: 'no',
                length: null,
                height: null,
                unit: 'mm',
            });
            expect(dialog.errors.value).toEqual({});
            dialog.submit();
            expect(sent).not.toHaveBeenCalled();
            expect(dialog.errors.value['values.dimension.width']).toBe(
                'measurements.invalid_number',
            );
            Object.assign(dialog.form.errors, {
                'values.name': 'Required',
                general: 'Conflict',
            });
            expect(dialog.otherErrors.value).toEqual({ general: 'Conflict' });
            dialog.updateField('dimension', {
                width: '2.5',
                length: null,
                height: null,
                unit: 'mm',
            });
            expect(
                dialog.errors.value['values.dimension.width'],
            ).toBeUndefined();
            dialog.submit();
            expect(sent).toHaveBeenCalledWith(
                'patch',
                '/item',
                {
                    values: {
                        dimension: {
                            width: '2.5',
                            length: null,
                            height: null,
                            unit: 'mm',
                        },
                    },
                    context: 1,
                },
                expect.objectContaining({ preserveScroll: true }),
            );
            open.value = false;
            await nextTick();
            open.value = true;
            await nextTick();
            expect(dialog.errors.value).toEqual({});
        } finally {
            scope.stop();
        }
    });

    it('retains allowed translations and never submits an unsupported schema', async () => {
        const { open, scope, dialog } = setup({
            onlyChanged: false,
            translationFields: [
                { locale: 'uk', key: 'name', label: 'Назва', max: 100 },
            ],
            initialTranslations: {
                uk: { name: 'Назва', ignored: 'bad' },
                en: { name: 'ignored' },
            },
        });
        try {
            open.value = true;
            await nextTick();
            expect(dialog.form.translations).toEqual({ uk: { name: 'Назва' } });
            dialog.submit();
            expect(sent.mock.calls[0]![2]).toMatchObject({
                translations: { uk: { name: 'Назва' } },
            });
        } finally {
            scope.stop();
        }
        const invalid = setup({
            schema: {
                version: 1,
                mode: 'edit',
                fields: [field('image', { component: 'logo-picker' })],
            },
        });
        try {
            invalid.open.value = true;
            await nextTick();
            expect(invalid.dialog.valid.value).toBe(false);
            invalid.dialog.submit();
            expect(sent).not.toHaveBeenCalled();
        } finally {
            invalid.scope.stop();
        }
    });
});
