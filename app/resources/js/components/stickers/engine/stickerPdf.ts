import type { PrintPayload } from './printPayload';
import { wrapInHtmlDocument } from './printPayload';

const CSS_DPI = 96;
const PDF_DPI = 300;

export function paperPixels(paper: PrintPayload['paper']) {
    return {
        width: Math.ceil((paper.widthMm / 25.4) * CSS_DPI),
        height: Math.ceil((paper.heightMm / 25.4) * CSS_DPI),
    };
}

/** Draw the same physical sheets (including print-only page margins) into a local PDF. */
export async function renderStickerPdf(
    payload: PrintPayload,
    signal: AbortSignal,
    progress: (current: number, total: number) => void = () => {},
): Promise<Blob> {
    const [{ default: render }, { jsPDF }] = await Promise.all([
        import('html2canvas-pro'),
        import('jspdf'),
    ]);
    signal.throwIfAborted();
    const { widthMm, heightMm, marginMm } = payload.paper;
    const pixels = paperPixels(payload.paper);
    const format: [number, number] = [widthMm, heightMm];
    const orientation = widthMm > heightMm ? 'landscape' : 'portrait';
    const pdf = new jsPDF({ unit: 'mm', format, orientation, compress: true });
    const frame = document.createElement('iframe');
    frame.setAttribute('sandbox', 'allow-same-origin');
    frame.setAttribute('aria-hidden', 'true');
    frame.tabIndex = -1;
    Object.assign(frame.style, {
        position: 'fixed',
        left: '-10000px',
        top: '0',
        border: 'none',
        width: `${pixels.width}px`,
        height: `${pixels.height}px`,
        pointerEvents: 'none',
    });
    const ready = new Promise<void>((resolve, reject) => {
        const timer = window.setTimeout(
            () => reject(new Error('PDF frame timeout')),
            10000,
        );
        frame.onload = () => {
            window.clearTimeout(timer);
            resolve();
        };
    });
    frame.srcdoc = wrapInHtmlDocument(
        payload.pageTitle,
        payload.printStyles,
        '',
    );
    document.body.append(frame);
    try {
        await ready;
        signal.throwIfAborted();
        const doc = frame.contentDocument;
        if (!doc) throw new Error('PDF frame unavailable');
        const page = doc.createElement('div');
        Object.assign(page.style, {
            width: `${widthMm}mm`,
            height: `${heightMm}mm`,
            padding: `${marginMm}mm`,
            boxSizing: 'border-box',
            overflow: 'hidden',
            backgroundColor: '#fff',
        });
        doc.body.append(page);
        for (const [index, html] of payload.pageContents.entries()) {
            signal.throwIfAborted();
            page.innerHTML = html;
            await doc.fonts.ready;
            await Promise.all(
                Array.from(page.querySelectorAll('img'), (img) => img.decode()),
            );
            signal.throwIfAborted();
            const canvas = await render(page, {
                backgroundColor: '#ffffff',
                scale: PDF_DPI / CSS_DPI,
                windowWidth: pixels.width,
                windowHeight: pixels.height,
                allowTaint: false,
                useCORS: false,
                logging: false,
                signal,
            });
            try {
                signal.throwIfAborted();
                if (index > 0) pdf.addPage(format, orientation);
                // Lossless QR/barcode and text rendering at 300 DPI.
                pdf.addImage(
                    canvas,
                    'PNG',
                    0,
                    0,
                    widthMm,
                    heightMm,
                    undefined,
                    'FAST',
                );
            } finally {
                canvas.width = canvas.height = 0;
            }
            progress(index + 1, payload.pageContents.length);
        }
        signal.throwIfAborted();
        return pdf.output('blob');
    } finally {
        frame.remove();
    }
}
