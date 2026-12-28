export function normalizePlacementQuantity(value: string | number): string {
    return String(value).replace(',', '.');
}

export function placementQuantityError(
    row: { available: string; fractional: boolean },
    value: string,
):
    | 'container.invalid_quantity'
    | 'item.whole_quantity'
    | 'item.allocated_quantity'
    | undefined {
    const quantity = Number(value);
    if (!/^\d+(?:\.\d{1,4})?$/.test(value) || quantity < 0.0001) {
        return 'container.invalid_quantity';
    }
    if (!row.fractional && !Number.isInteger(quantity)) {
        return 'item.whole_quantity';
    }
    if (!(quantity <= Math.min(Number(row.available), 9999.9999))) {
        return 'item.allocated_quantity';
    }

    return undefined;
}
