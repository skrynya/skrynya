import { describe, expect, it } from 'vite-plus/test';
import {
    updateDimension,
    validateDimension,
} from '@/components/forms/dimensionEditor';
import { schemaDimensionValidation } from '@/components/forms/schemaFormState';
import type { FormSchema } from '@/types/form-schema';

const current = { width: '4.5', length: '6', height: '3', unit: 'm' };
const limits = {
    min: 0.0001,
    max: 1000000000,
    precision: 4,
    units: ['mm', 'cm', 'dm', 'm'],
};
const translate = (key: string) => key;

describe('dimension validation', () => {
    it.each([
        'abc',
        '-',
        '1.2.3',
        '1e3',
        '0',
        '-2',
        '1000000001',
        '0.00001',
        '1.23456',
        ' ',
    ])(
        'preserves invalid text %s rather than clearing an existing axis',
        (invalid) => {
            const updated = updateDimension(current, 'width', invalid, 'm');
            expect(updated.width).toBe(invalid);
            expect(updated.length).toBe('6');
            expect(
                validateDimension(updated, limits, translate).width,
            ).toBeTruthy();
            expect(current.width).toBe('4.5');
        },
    );
    it('accepts a decimal comma, valid bounds and deliberate clearing', () => {
        const updated = updateDimension(current, 'width', '1,2345', 'm');
        expect(updated.width).toBe('1.2345');
        expect(validateDimension(updated, limits, translate)).toEqual({});
        expect(
            validateDimension(
                { ...current, width: '0.0001', length: '1000000000' },
                limits,
                translate,
            ),
        ).toEqual({});
        const cleared = updateDimension(current, 'width', '', 'm');
        expect(cleared.width).toBeNull();
        expect(validateDimension(cleared, limits, translate)).toEqual({});
    });
    it('validates dimensions from hidden sections before sending the schema form', () => {
        const schema: FormSchema = {
            version: 1,
            mode: 'edit',
            fields: [
                {
                    key: 'dimension',
                    component: 'dimension',
                    label: 'Dimensions',
                    order: 1,
                    required: false,
                    readOnly: false,
                    disabled: false,
                    translatable: false,
                    group: 'dimensions',
                    placeholder: null,
                    description: null,
                    props: limits,
                    options: limits.units.map((value) => ({
                        value,
                        label: value,
                        disabled: false,
                    })),
                },
            ],
        };
        expect(
            schemaDimensionValidation(
                schema,
                { dimension: { ...current, width: 'wrong' } },
                'flat',
                translate,
            ),
        ).toEqual({
            'dimension.width': 'measurements.invalid_number',
        });
        expect(
            schemaDimensionValidation(
                schema,
                { dimension: { ...current, unit: 'km' } },
                'nested',
                translate,
            ),
        ).toEqual({
            'values.dimension.unit': 'measurements.invalid_unit',
        });
        expect(
            schemaDimensionValidation(
                schema,
                { dimension: current },
                'flat',
                translate,
            ),
        ).toEqual({});
    });
});
