/**
 * Pure TypeScript Code 128 (Subset B) SVG Barcode Generator.
 * Zero external dependencies. Generates crisp, scalable SVG bars.
 */

// Patterns for Code 128 values 0 to 106.
// Each 6-digit string represents alternating widths of (bar, space, bar, space, bar, space).
// Total module sum per pattern is exactly 11 modules (Stop pattern 106 is 13 modules: 2331112).
const CODE128_PATTERNS: string[] = [
    '212222',
    '222122',
    '222221',
    '121223',
    '121322',
    '131222',
    '122213',
    '122312',
    '132212',
    '221213', // 0-9
    '221312',
    '231212',
    '112232',
    '122132',
    '122231',
    '113222',
    '123122',
    '123221',
    '223211',
    '221132', // 10-19
    '221231',
    '213212',
    '223112',
    '312131',
    '311222',
    '321122',
    '321221',
    '312212',
    '322112',
    '322211', // 20-29
    '212123',
    '212321',
    '232121',
    '111323',
    '131123',
    '131321',
    '112313',
    '132113',
    '132311',
    '211313', // 30-39
    '231113',
    '231311',
    '112133',
    '112331',
    '132131',
    '113123',
    '113321',
    '133121',
    '313121',
    '211331', // 40-49
    '231131',
    '213113',
    '213311',
    '213131',
    '311123',
    '311321',
    '331121',
    '312113',
    '312311',
    '332111', // 50-59
    '314111',
    '221411',
    '431111',
    '111224',
    '111422',
    '121124',
    '121421',
    '141122',
    '141221',
    '112214', // 60-69
    '112412',
    '122114',
    '122411',
    '142112',
    '142211',
    '241211',
    '221114',
    '413111',
    '241112',
    '134111', // 70-79
    '111242',
    '121142',
    '121241',
    '114212',
    '124112',
    '124211',
    '411212',
    '421112',
    '421211',
    '212141', // 80-89
    '214121',
    '412121',
    '111143',
    '111341',
    '131141',
    '114113',
    '114311',
    '411113',
    '411311',
    '113141', // 90-99
    '114131',
    '311141',
    '411131',
    '211412',
    '211214',
    '211232',
    '2331112', // 100-106 (104=Start B, 106=Stop)
];

const START_CODE_B = 104;
const STOP_CODE = 106;

export interface BarcodeRenderOptions {
    height?: number; // Height in mm or px (default 12)
    barWidth?: number; // Base unit module width in mm or px (default 0.28)
    showText?: boolean;
    color?: string;
    bgColor?: string;
}

/**
 * Encode string into Code 128 (Subset B) values including Start, Checksum and Stop codes.
 */
export function encodeCode128B(text: string): number[] | null {
    if (!text || text.length === 0) return null;

    // Filter to standard printable ASCII (32 to 126)
    const sanitized = text.replace(/[^\x20-\x7E]/g, '');
    if (sanitized.length === 0) return null;

    const values: number[] = [START_CODE_B];
    let checksum = START_CODE_B;

    for (let i = 0; i < sanitized.length; i++) {
        const charCode = sanitized.charCodeAt(i);
        const code128Val = charCode - 32;
        values.push(code128Val);
        checksum += code128Val * (i + 1);
    }

    const checkDigit = checksum % 103;
    values.push(checkDigit);
    values.push(STOP_CODE);

    return values;
}

/**
 * Generate pure SVG string for a Code 128 barcode.
 */
export function generateBarcode128Svg(
    text: string,
    options: BarcodeRenderOptions = {},
): string {
    const values = encodeCode128B(text);
    if (!values) return '';

    const height = options.height ?? 12; // mm
    const barWidth = options.barWidth ?? 0.28; // mm
    const color = options.color ?? '#000000';
    const showText = options.showText ?? true;

    let totalModules = 0;
    const barRuns: { isBar: boolean; width: number }[] = [];

    for (const val of values) {
        const pattern = CODE128_PATTERNS[val];
        if (!pattern) continue;

        let isBar = true;
        for (let i = 0; i < pattern.length; i++) {
            const widthModules = parseInt(pattern[i], 10);
            barRuns.push({ isBar, width: widthModules });
            totalModules += widthModules;
            isBar = !isBar;
        }
    }

    // Add 10-module quiet zones at start and end
    const quietZoneModules = 10;
    const totalWidthModules = totalModules + quietZoneModules * 2;
    const svgWidth = totalWidthModules * barWidth;
    const barcodeHeight = showText ? height * 0.78 : height;

    let currentX = quietZoneModules * barWidth;
    let rectsSvg = '';

    for (const run of barRuns) {
        const runWidth = run.width * barWidth;
        if (run.isBar) {
            rectsSvg += `<rect x="${currentX.toFixed(2)}" y="0" width="${runWidth.toFixed(2)}" height="${barcodeHeight.toFixed(2)}" fill="${color}" />`;
        }
        currentX += runWidth;
    }

    const textSvg = showText
        ? `<text x="${(svgWidth / 2).toFixed(2)}" y="${height.toFixed(2)}" text-anchor="middle" font-family="monospace" font-size="${(height * 0.22).toFixed(2)}" font-weight="600" fill="${color}">${escapeHtml(text)}</text>`
        : '';

    return `
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${svgWidth.toFixed(2)} ${height.toFixed(2)}" width="${svgWidth.toFixed(2)}mm" height="${height.toFixed(2)}mm" style="max-width: 100%; height: auto; display: block; margin: 0 auto;">
            ${rectsSvg}
            ${textSvg}
        </svg>
    `.trim();
}

function escapeHtml(str: string): string {
    return str
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}
