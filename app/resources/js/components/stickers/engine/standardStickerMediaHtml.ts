import { __ } from '@/composables/useTranslation';
import type { PrintContext } from './printLayoutTypes';
import { escapeHtml } from './stickerHtmlText';
import type { ModelTheme, PrintableEntity } from './types';
import { renderQrImage } from './stickerSvgHtml';
import { generateBarcode128Svg } from './barcode128';

export function renderStickerImages(
    item: PrintableEntity,
    itemCtx: PrintContext,
) {
    const imageTarget = itemCtx.imagePrintTarget ?? 'both';
    const hasImage = Boolean(
        itemCtx.showImage &&
        item.image &&
        (imageTarget === 'model' || imageTarget === 'both'),
    );
    const imagePos = itemCtx.imagePosition ?? 'left';

    const renderImage = (position: 'left' | 'top' | 'right'): string =>
        hasImage && imagePos === position
            ? `
        <div class="sticker-image-${position}">
            <img src="${escapeHtml(item.image)}" alt="${escapeHtml(item.title)}" />
        </div>
    `
            : '';

    return {
        imageTarget,
        hasImage,
        imageLeftHtml: renderImage('left'),
        imageTopHtml: renderImage('top'),
        imageRightHtml: renderImage('right'),
    };
}

export function renderStickerCodes(
    item: PrintableEntity,
    itemCtx: PrintContext,
    theme: ModelTheme,
) {
    const { isLarge, qrMap } = itemCtx;
    const qrImageHtml = renderQrImage(qrMap[item.url]);
    const barcodeType = itemCtx.barcodeType ?? 'qr';
    const showBarcode1D =
        (barcodeType === 'code128' || barcodeType === 'both') && item.code;
    const barcode1DSvg = showBarcode1D
        ? generateBarcode128Svg(item.code, {
              height: isLarge ? 12 : 9,
              showText: barcodeType === 'code128',
          })
        : '';

    const qrColumnHtml =
        barcodeType !== 'code128'
            ? `
                    <div class="top-qr" style="width: ${itemCtx.topQrWidth} !important; --sticker-border-color: ${theme.borderColor}; border: 1.5px solid ${theme.borderColor} !important; background: #ffffff;">
                        <div class="qr-box" style="width: ${itemCtx.qrBoxSize} !important; height: ${itemCtx.qrBoxSize} !important;">
                            ${qrImageHtml}
                        </div>
                        <div class="scan-badge" style="color: ${theme.headerText} !important;">
                            ${__('stickers.qr_scan_badge')}
                        </div>
                    </div>
                `
            : `
                    <div class="top-qr" style="width: ${itemCtx.topQrWidth} !important; --sticker-border-color: ${theme.borderColor}; border: 1.5px solid ${theme.borderColor} !important; background: #ffffff; display: flex; align-items: center; justify-content: center; padding: 2px;">
                        ${barcode1DSvg}
                    </div>
                `;
    return { barcodeType, barcode1DSvg, qrColumnHtml };
}
