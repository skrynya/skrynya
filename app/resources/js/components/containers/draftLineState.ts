import type { DraftRow, DraftLine } from '@/types/containers';
import {
    normalizePlacementQuantity,
    placementQuantityError,
} from '@/lib/placementQuantity';

export { placementQuantityError as draftQuantityError } from '@/lib/placementQuantity';

export function draftStorageKey(
    userId: number,
    organizationId: number,
): string {
    return `skrynya.container-draft.${userId}.${organizationId}`;
}

export function reconcileDraft(
    rows: DraftRow[],
    previous: unknown,
): Record<number, DraftLine> {
    const values =
        previous && typeof previous === 'object'
            ? (previous as Record<number, Partial<DraftLine>>)
            : {};
    return Object.fromEntries(
        rows.map((row) => {
            const line = values[row.id];
            const allowed = new Set(row.choices.map((choice) => choice.id));
            const serials =
                row.serialized && Array.isArray(line?.serial_ids)
                    ? [
                          ...new Set(
                              line.serial_ids.filter((id) => allowed.has(id)),
                          ),
                      ]
                    : [];
            const instances =
                row.tracked && Array.isArray(line?.bundle_instance_ids)
                    ? [
                          ...new Set(
                              line.bundle_instance_ids.filter((id) =>
                                  allowed.has(id),
                              ),
                          ),
                      ]
                    : [];
            const quantity = row.serialized
                ? String(serials.length)
                : row.tracked
                  ? String(instances.length)
                  : typeof line?.quantity === 'string'
                    ? line.quantity.slice(0, 24)
                    : String(Math.min(1, Number(row.available)));
            return [
                row.id,
                {
                    item_id: row.id,
                    quantity,
                    serial_ids: serials,
                    bundle_instance_ids: instances,
                },
            ];
        }),
    );
}

export function draftIdentities(row: DraftRow, line: DraftLine): number[] {
    return row.tracked ? line.bundle_instance_ids : line.serial_ids;
}

export function updateDraftIdentities(
    row: DraftRow,
    line: DraftLine,
    next: (string | number)[],
): DraftLine {
    const ids = next.map(Number);
    return {
        ...line,
        quantity: String(ids.length),
        [row.tracked ? 'bundle_instance_ids' : 'serial_ids']: ids,
    };
}

export function updateDraftQuantity(
    line: DraftLine,
    next: string | number,
): DraftLine {
    return { ...line, quantity: normalizePlacementQuantity(next) };
}

export function validDraft(
    rows: DraftRow[],
    lines: Record<number, DraftLine>,
): boolean {
    return (
        rows.length > 0 &&
        rows.every((row) => {
            const line = lines[row.id];
            if (
                !line ||
                !row.eligible ||
                placementQuantityError(row, line.quantity)
            ) {
                return false;
            }
            const qty = Number(line.quantity);
            return (
                (!row.serialized || line.serial_ids.length === qty) &&
                (!row.tracked || line.bundle_instance_ids.length === qty)
            );
        })
    );
}
