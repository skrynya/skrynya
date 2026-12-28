import { describe, expect, it } from 'vitest';
import {
    draftStorageKey,
    reconcileDraft,
    validDraft,
    draftQuantityError,
    draftIdentities,
    updateDraftQuantity,
    updateDraftIdentities,
} from '@/components/containers/draftLineState';
import type { DraftRow } from '@/types/containers';
const row: DraftRow = {
    id: 12,
    name: 'Tools',
    available: '3.5000',
    fractional: true,
    serialized: false,
    tracked: false,
    eligible: true,
    choices: [],
    unit: 'm',
};
describe('container draft state', () => {
    it('preserves authorized quantities after reload and separates user and organization', () => {
        const saved = {
            12: { item_id: 12, quantity: '2.3' },
            99: { item_id: 99, quantity: '1' },
        };
        const state = reconcileDraft([row], JSON.parse(JSON.stringify(saved)));
        expect(state[12]?.quantity).toBe('2.3');
        expect(Object.keys(state)).toEqual(['12']);
        expect(validDraft([row], state)).toBe(true);
        expect(draftStorageKey(1, 2)).not.toBe(draftStorageKey(2, 1));
    });
    it('rejects stale quantities, fractions for whole units and missing serials', () => {
        const state = reconcileDraft([row], { 12: { quantity: '8' } });
        expect(validDraft([row], state)).toBe(false);
        expect(
            validDraft(
                [{ ...row, fractional: false }],
                reconcileDraft([row], { 12: { quantity: '1.3' } }),
            ),
        ).toBe(false);
        const serial = {
            ...row,
            serialized: true,
            choices: [{ id: 42, label: 'S1' }],
        };
        const reconciled = reconcileDraft([serial], {
            12: { serial_ids: [42, 77, 42] },
        });
        expect(reconciled[12]?.serial_ids).toEqual([42]);
        expect(validDraft([serial], reconciled)).toBe(true);
    });
});

it('shares the quantity validation between the draft submit state and field errors', () => {
    const line = reconcileDraft([row], {})[12]!;
    const checks = [
        ['0', 'container.invalid_quantity'],
        ['0.12345', 'container.invalid_quantity'],
        ['3.5001', 'item.allocated_quantity'],
        ['0.3', undefined],
    ] as const;
    for (const [quantity, error] of checks) {
        expect(draftQuantityError(row, quantity)).toBe(error);
        expect(validDraft([row], { 12: { ...line, quantity } })).toBe(!error);
    }
    expect(draftQuantityError({ ...row, fractional: false }, '0.3')).toBe(
        'item.whole_quantity',
    );
    expect(updateDraftQuantity(line, '0,25')).toEqual({
        ...line,
        quantity: '0.25',
    });
});

it('updates only the selected identity kind and derives the quantity from the selection', () => {
    const line = reconcileDraft([row], {})[12]!;
    const serial = { ...row, serialized: true, fractional: false };
    const bundle = { ...row, tracked: true, fractional: false };
    const serialLine = updateDraftIdentities(serial, line, ['42', 43]);
    const bundleLine = updateDraftIdentities(bundle, line, ['81']);
    expect(draftIdentities(serial, serialLine)).toEqual([42, 43]);
    expect(serialLine).toEqual({
        ...line,
        quantity: '2',
        serial_ids: [42, 43],
    });
    expect(draftIdentities(bundle, bundleLine)).toEqual([81]);
    expect(bundleLine).toEqual({
        ...line,
        quantity: '1',
        bundle_instance_ids: [81],
    });
    expect(updateDraftIdentities(bundle, bundleLine, []).quantity).toBe('0');
});
