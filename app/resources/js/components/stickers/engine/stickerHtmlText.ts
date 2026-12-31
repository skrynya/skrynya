import { extractShortUnit, resolveSafeString } from './stickerData';

const HTML_ESCAPES: Record<string, string> = {
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;',
};

/**
 * Escape a value for safe interpolation into generated HTML.
 */
export function escapeHtml(value: unknown): string {
    const str =
        typeof value === 'string' ||
        typeof value === 'number' ||
        typeof value === 'boolean' ||
        typeof value === 'bigint' ||
        typeof value === 'symbol'
            ? String(value)
            : value == null
              ? ''
              : resolveSafeString(value);
    return str.replace(/[&<>"']/g, (char) => HTML_ESCAPES[char]);
}

export function formatQuantity(
    quantity: number | string,
    unit?: string,
): string {
    const shortUnit = extractShortUnit(unit);
    return escapeHtml(`×${quantity} ${shortUnit}`.trim());
}
