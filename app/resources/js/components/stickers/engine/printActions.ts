import { onScopeDispose } from 'vue';
import { isStandaloneApp } from './device';
import type { PrintPayload } from './printPayload';

/**
 * Whether the current device should print through the on-page print mount instead of a popup/iframe.
 */
function isMobileDevice(): boolean {
    return (
        /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent) ||
        isStandaloneApp() ||
        window.innerWidth <= 768
    );
}

type PrintGuard = () => boolean;

/** Capture one output request; closing or unmounting invalidates even identical HTML. */
export function usePrintRevisionGuard(
    currentHtml: () => string | null | undefined,
) {
    let epoch = 0;
    function invalidate(): void {
        epoch++;
    }
    function capture(html: string): PrintGuard {
        const request = ++epoch;
        return () => epoch === request && currentHtml() === html;
    }

    onScopeDispose(invalidate);
    return { capture, invalidate };
}

function mayDispatch(isCurrent: PrintGuard): boolean {
    return isCurrent() && document.visibilityState !== 'hidden';
}

export function triggerMobileDirectPrint(
    printStyles: string,
    bodyContentHtml: string,
    isCurrent: PrintGuard = () => true,
): void {
    if (!mayDispatch(isCurrent)) return;
    const mount =
        document.getElementById('wm-mobile-print-mount') ??
        document.createElement('div');
    mount.id = 'wm-mobile-print-mount';
    document.body.appendChild(mount);
    mount.innerHTML = `
        <style id="wm-mobile-print-styles">
            @media screen {
                #wm-mobile-print-mount {
                    display: none !important;
                    visibility: hidden !important;
                }
            }
            @media print {
                html, body {
                    overflow: visible !important;
                    height: auto !important;
                    min-height: auto !important;
                    max-height: none !important;
                    background: #ffffff !important;
                    color: #000000 !important;
                    pointer-events: auto !important;
                    position: static !important;
                }
                body > *:not(#wm-mobile-print-mount) {
                    display: none !important;
                    visibility: hidden !important;
                    height: 0 !important;
                    overflow: hidden !important;
                }
                [data-radix-portal], [data-reka-portal], [data-slot="dialog-overlay"], [data-slot="dialog-content"], [role="dialog"], [aria-modal="true"] {
                    display: none !important;
                    visibility: hidden !important;
                }
                #wm-mobile-print-mount {
                    display: block !important;
                    visibility: visible !important;
                    position: static !important;
                    width: 100% !important;
                    height: auto !important;
                    margin: 0 !important;
                    padding: 0 !important;
                    overflow: visible !important;
                }
                #wm-mobile-print-mount * {
                    visibility: visible !important;
                    -webkit-print-color-adjust: exact !important;
                    print-color-adjust: exact !important;
                }
            }
            ${printStyles}
        </style>
        ${bodyContentHtml}
    `;

    const cleanup = () => {
        window.removeEventListener('afterprint', cleanup);
        clearTimeout(fallbackTimer);
        mount.remove();
    };
    window.addEventListener('afterprint', cleanup);

    // Safety fallback: remove after 2 minutes if afterprint event was not fired
    const fallbackTimer = setTimeout(cleanup, 120000);

    // Synchronous execution preserves the transient user activation token required by iOS WebKit
    try {
        window.focus();
        if (!mayDispatch(isCurrent)) {
            cleanup();
            return;
        }
        window.print();
    } catch (e) {
        cleanup();
        console.error('Direct window print error', e);
    }
}

/**
 * Print through a hidden iframe (desktop browsers), falling back to direct print on failure.
 */
function printViaHiddenFrame(
    { fullHtmlDoc, printStyles, bodyContentHtml }: PrintPayload,
    isCurrent: PrintGuard,
): void {
    if (!mayDispatch(isCurrent)) return;
    const printFrame = document.createElement('iframe');
    printFrame.style.position = 'fixed';
    printFrame.style.top = '-9999px';
    printFrame.style.left = '-9999px';
    printFrame.style.width = '0px';
    printFrame.style.height = '0px';
    printFrame.style.border = 'none';
    document.body.appendChild(printFrame);

    function fallback(): void {
        printFrame.remove();
        triggerMobileDirectPrint(printStyles, bodyContentHtml, isCurrent);
    }

    const frameDoc =
        printFrame.contentDocument || printFrame.contentWindow?.document;
    if (!frameDoc) {
        fallback();
        return;
    }
    try {
        frameDoc.open();
        frameDoc.write(fullHtmlDoc);
        frameDoc.close();
    } catch {
        fallback();
        return;
    }

    setTimeout(() => {
        if (!mayDispatch(isCurrent)) {
            printFrame.remove();
            return;
        }
        const frameWindow = printFrame.contentWindow;
        if (!frameWindow) {
            fallback();
            return;
        }
        try {
            frameWindow.focus();
        } catch {
            fallback();
            return;
        }
        if (!mayDispatch(isCurrent)) {
            printFrame.remove();
            return;
        }
        try {
            frameWindow.print();
        } catch (error) {
            // Native printing may have started before the error; do not dispatch again.
            console.error('Batch print error', error);
        } finally {
            setTimeout(() => printFrame.remove(), 5000);
        }
    }, 250);
}

/**
 * Print the payload on the current device.
 *
 * Mobile devices (iOS Safari, iPhone PWA / standalone web app, Android) invoke the system print dialog
 * directly through a DOM print mount, avoiding popup blockers and blank tabs. Desktop browsers print
 * through a seamless hidden iframe.
 */
export function printStickers(
    payload: PrintPayload,
    isCurrent: PrintGuard = () => true,
): void {
    if (!mayDispatch(isCurrent)) return;
    if (isMobileDevice()) {
        triggerMobileDirectPrint(
            payload.printStyles,
            payload.bodyContentHtml,
            isCurrent,
        );
        return;
    }

    printViaHiddenFrame(payload, isCurrent);
}
