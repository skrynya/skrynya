/// <reference types="node" />
import { readFileSync } from 'node:fs';
import {
    defaultSettings,
    normalizeParts,
    templateSettings,
    type PrintSettings,
} from '../stickerSettings';
import { buildStickerPrintOptions } from '../stickerPrintOptions';
import { computeAutoFilledItems } from '../engine/printRecipe';
import { generatePrintPayload } from '../engine/printPayload';
import { encodeCode128B } from '../engine/barcode128';
import type { PrintableEntity, PrintTemplate, QrMap } from '../engine/types';
import type { StickerPalette } from '../stickerPalette';
import { paletteValue } from '../stickerPalette';
import { configurePrintTranslation } from './translation';

type Job = {
    items: PrintableEntity[];
    template: PrintTemplate | null;
    settings: Omit<Partial<PrintSettings>, 'skipped_slots'> & {
        skipped_slots?: number[];
    };
    palette: StickerPalette;
    qr: QrMap;
    images: Record<string, string>;
    locale: string;
    translations: Record<string, string>;
    print_date: string;
};

function render(job: Job): string | null {
    configurePrintTranslation(job.locale, job.translations);
    const base = job.template
        ? templateSettings(job.template)
        : defaultSettings();
    const settings: PrintSettings = {
        ...base,
        ...job.settings,
        accent_colors: paletteValue({
            ...base.accent_colors,
            ...job.settings.accent_colors,
        }),
        visible_fields: {
            ...base.visible_fields,
            ...job.settings.visible_fields,
        },
        skipped_slots:
            job.settings.skipped_slots?.join(',') ?? base.skipped_slots,
    };
    const recipe = job.template
        ? {
              ...job.template,
              items_config: normalizeParts(job.template, settings),
          }
        : null;
    const options = buildStickerPrintOptions(
        settings,
        recipe,
        job.palette,
        job.qr,
        job.print_date,
    );
    const copies =
        job.items.reduce((sum, item) => sum + (item.copies ?? 1), 0) *
        (recipe?.items_config.reduce((sum, part) => sum + part.copies, 0) || 1);
    if (copies > 600) return null;
    const rows = computeAutoFilledItems(job.items, options, recipe).map(
        (row) => ({ ...row, copies: 1 }),
    );
    if (
        rows.some(
            (row) =>
                (row.variantOverride ?? options.variant) !== 'qr_only' &&
                (row.barcodeTypeOverride ?? options.barcodeType) ===
                    'code128' &&
                !encodeCode128B(row.code),
        )
    )
        return null;
    const payload = generatePrintPayload(rows, options);
    if (!payload) return null;
    // Image bytes are transmitted once, then expanded only within the standalone document's byte budget.
    const html = payload.fullHtmlDoc.replace(
        "img-src 'self' data: blob:",
        'img-src data:',
    );
    const tokens = /src="skrynya-image:([a-f0-9]{64})"/g;
    let bytes = Buffer.byteLength(html);
    for (const match of html.matchAll(tokens)) {
        bytes += job.images[match[1]]?.length ?? 0;
        if (bytes > 16 * 1024 * 1024) return null;
    }
    return html.replace(
        tokens,
        (_, key: string) => `src="${job.images[key] ?? ''}"`,
    );
}

try {
    const job = JSON.parse(readFileSync(0, 'utf8')) as Job;
    const html = render(job);
    if (html === null || Buffer.byteLength(html) > 16 * 1024 * 1024) {
        process.exitCode = 2;
    } else {
        process.stdout.write(html);
    }
} catch {
    process.exitCode = 1;
}
