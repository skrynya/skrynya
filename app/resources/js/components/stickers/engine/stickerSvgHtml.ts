import type { PrintContext } from './printLayoutTypes';
import { escapeHtml } from './stickerHtmlText';
import type { ModelTheme, QrMap } from './types';

const compactBrandPath =
    'M5 14H75Q76 14 76 15V27H4V15Q4 14 5 14ZM8 31H72V64Q72 65 71 65H9Q8 65 8 64ZM40 35 55 48 40 61 25 48Z';
export function getPrintIcon(
    name: 'mapPin' | 'box' | 'package',
    isLarge: boolean = false,
    color: string = '#111827',
): string {
    const size = isLarge ? 12 : 9;
    if (name === 'mapPin') {
        return `<svg xmlns="http://www.w3.org/2000/svg" width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="${color}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle; display: inline-block; flex-shrink: 0;"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/></svg>`;
    }
    if (name === 'box') {
        return `<svg xmlns="http://www.w3.org/2000/svg" width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="${color}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle; display: inline-block; flex-shrink: 0;"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>`;
    }
    return `<svg xmlns="http://www.w3.org/2000/svg" width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="${color}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle; display: inline-block; flex-shrink: 0;"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>`;
}

export function getPrintLogoSvg(
    color: string = '#111827',
    width: number = 10,
    height: number = 14,
): string {
    return `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}" viewBox="0 0 80 80" fill="${escapeHtml(color)}" style="vertical-align: middle; display: inline-block; flex-shrink: 0;"><path fill-rule="evenodd" d="${compactBrandPath}"/></svg>`;
}

/**
 * Render the entity type badge as a vector SVG so it is NEVER stripped
 * by browser print background graphics suppression.
 */
export function renderTypeBadgeSvg(
    typeText: string,
    theme: ModelTheme,
    variant: 'standard' | 'qr_only',
    ctx: PrintContext,
): string {
    const isStandard = variant === 'standard';
    const fontSize = isStandard
        ? ctx.isSmall
            ? 7
            : ctx.isLarge
              ? 10
              : 8
        : ctx.qrCount === '70'
          ? 4.5
          : ctx.qrCount === '40'
            ? 5.5
            : ctx.qrCount === '12'
              ? 7
              : 6;

    const padX = isStandard
        ? ctx.isSmall
            ? 6
            : ctx.isLarge
              ? 10
              : 8
        : ctx.qrCount === '70'
          ? 3.5
          : ctx.qrCount === '40'
            ? 4.5
            : 6;
    const padY = isStandard
        ? ctx.isSmall
            ? 2.5
            : ctx.isLarge
              ? 4
              : 3
        : ctx.qrCount === '70'
          ? 1.5
          : 2;

    const approxCharWidth = fontSize * 0.72;
    const textWidth = Math.ceil(typeText.length * approxCharWidth);
    const width = Math.max(24, Math.ceil(textWidth + padX * 2));
    const height = Math.ceil(fontSize + padY * 2 + 1);
    const radius = isStandard ? 3.5 : 2.5;

    return `<svg class="sticker-type-badge-svg" xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}" viewBox="0 0 ${width} ${height}" style="vertical-align: middle; display: inline-block; flex-shrink: 0;"><rect x="0.5" y="0.5" width="${width - 1}" height="${height - 1}" rx="${radius}" fill="${theme.badgeBg}" stroke="${theme.borderColor}" stroke-width="1" /><text x="50%" y="50%" dominant-baseline="central" text-anchor="middle" fill="${theme.badgeText}" font-family="system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif" font-size="${fontSize}px" font-weight="900" letter-spacing="0.4px">${escapeHtml(typeText)}</text></svg>`;
}

/**
 * Render the QR image (inline SVG or data URI) or a placeholder when it is not loaded yet.
 */
export function renderQrImage(qr: QrMap[string] | undefined): string {
    if (qr?.svg && /<(mask|defs)\b/.test(qr.svg)) {
        const uri =
            'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(qr.svg);
        return `<img src="${escapeHtml(uri)}" style="width: 100%; height: 100%; object-fit: contain;" alt="QR" />`;
    }
    if (qr?.svg) {
        return `<div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;">${qr.svg}</div>`;
    }
    if (qr?.dataUri) {
        return `<img src="${escapeHtml(qr.dataUri)}" style="width: 100%; height: 100%; object-fit: contain;" alt="QR" />`;
    }
    return `<div style="font-size: 8px; color: #9ca3af;">QR</div>`;
}
