/** Derive page-local checkbox state without discarding selections outside the current filters/page. */
export function directoryPageSelection(
    pageIds: readonly number[],
    selectedIds: readonly number[],
) {
    const selected = new Set(selectedIds);
    const visible = pageIds.filter((id) => selected.has(id));
    const all = pageIds.length > 0 && visible.length === pageIds.length;
    return {
        checked: all ? true : visible.length > 0 ? ('mixed' as const) : false,
        all,
        hiddenCount: selected.size - visible.length,
        // Adding sends only missing IDs; deselecting sends only the visible page.
        change: {
            item_ids: all ? visible : pageIds.filter((id) => !selected.has(id)),
            selected: !all,
        },
    };
}
