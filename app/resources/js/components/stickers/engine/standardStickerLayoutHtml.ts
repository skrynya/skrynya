import type { PrintContext } from './printLayoutTypes';
import type { BarcodeType } from './types';

export interface StandardStickerMarkup {
    itemCtx: PrintContext;
    compactThermal: boolean;
    indexAttr: string;
    stickerStyle: string;
    qrColumnHtml: string;
    headerHtml: string;
    headlinesHtml: string;
    detailedListHtml: string;
    showLocation: boolean;
    showQuantity: boolean;
    shownLocationHtml: string;
    shownStatsHtml: string;
    footerHtml: string;
    customFooterNoteHtml: string;
    imageLeftHtml: string;
    imageTopHtml: string;
    imageRightHtml: string;
    barcodeType: BarcodeType;
    barcode1DSvg: string;
}

export function renderStandardStickerLayout({
    itemCtx,
    compactThermal,
    indexAttr,
    stickerStyle,
    qrColumnHtml,
    headerHtml,
    headlinesHtml,
    detailedListHtml,
    showLocation,
    showQuantity,
    shownLocationHtml,
    shownStatsHtml,
    footerHtml,
    customFooterNoteHtml,
    imageLeftHtml,
    imageTopHtml,
    imageRightHtml,
    barcodeType,
    barcode1DSvg,
}: StandardStickerMarkup): string {
    if (compactThermal) {
        return `
            <div class="sticker sticker-${itemCtx.size} sticker-${itemCtx.variant} sticker-thermal-compact"${indexAttr} style="${stickerStyle}">
                <div class="compact-thermal-side">
                    ${qrColumnHtml}
                </div>
                ${headerHtml}
                ${headlinesHtml}
                ${detailedListHtml}
                ${
                    showLocation || showQuantity
                        ? `
                    <div class="compact-thermal-meta">
                        ${shownLocationHtml}
                        ${shownStatsHtml}
                    </div>
                `
                        : ''
                }
                ${footerHtml}
                ${customFooterNoteHtml}
            </div>
        `;
    }

    return `
        <div class="sticker sticker-${itemCtx.size} sticker-${itemCtx.variant}"${indexAttr} style="${stickerStyle}">
            <!-- Full-Width Brand Header -->
            ${headerHtml}

            ${imageTopHtml}

            <!-- Top Row: Info (Left/Center) + QR / Barcode (Right) -->
            <div class="top-row" style="min-height: ${itemCtx.topQrWidth} !important;">
                ${imageLeftHtml}
                <div class="top-info">
                    ${headlinesHtml}

                    ${shownLocationHtml}

                    ${shownStatsHtml}

                    ${
                        barcodeType === 'both' && barcode1DSvg
                            ? `
                        <div style="margin-top: 3px; max-width: 100%;">
                            ${barcode1DSvg}
                        </div>
                    `
                            : ''
                    }
                </div>
                ${imageRightHtml}

                <!-- Right Code Column (QR code or 1D Barcode) -->
                ${qrColumnHtml}
            </div>

            <!-- Full-Width Middle Detailed Box (Containers & Items) -->
            ${detailedListHtml}

            <!-- Full-Width Footer -->
            ${footerHtml}

            ${customFooterNoteHtml}
        </div>
    `;
}
