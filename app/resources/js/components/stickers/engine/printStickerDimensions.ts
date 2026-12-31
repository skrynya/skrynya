import type { QrOnlyCount, StickerSize, ThermalRollSize } from './types';

interface QrOnlyDimensions {
    width: string;
    height: string;
    qrBox: string;
}

interface StandardDimensions {
    width: string;
    heights: { basic: string; middle: string; full: string };
    topQrWidth: string;
    qrBox: string;
}

export const QR_ONLY_DIMENSIONS: Record<QrOnlyCount, QrOnlyDimensions> = {
    '12': { width: '58mm', height: '58mm', qrBox: '36mm' },
    '24': { width: '43mm', height: '40mm', qrBox: '24mm' },
    '40': { width: '34mm', height: '30mm', qrBox: '18mm' },
    '70': { width: '24mm', height: '24mm', qrBox: '15mm' },
    thermal: { width: '50mm', height: '50mm', qrBox: '30mm' },
};

export const THERMAL_DIMENSIONS_CONFIG: Record<
    ThermalRollSize,
    StandardDimensions
> = {
    '105': {
        width: '105mm',
        heights: { basic: '50mm', middle: '75mm', full: '105mm' },
        topQrWidth: '32mm',
        qrBox: '26mm',
    },
    '58x40': {
        width: '58mm',
        heights: { basic: '40mm', middle: '40mm', full: '40mm' },
        topQrWidth: '22mm',
        qrBox: '18mm',
    },
    '58x30': {
        width: '58mm',
        heights: { basic: '30mm', middle: '30mm', full: '30mm' },
        topQrWidth: '18mm',
        qrBox: '15mm',
    },
    '100x50': {
        width: '100mm',
        heights: { basic: '50mm', middle: '50mm', full: '50mm' },
        topQrWidth: '32mm',
        qrBox: '26mm',
    },
    '100x150': {
        width: '100mm',
        heights: { basic: '75mm', middle: '110mm', full: '150mm' },
        topQrWidth: '38mm',
        qrBox: '32mm',
    },
};

export const STANDARD_DIMENSIONS: Record<StickerSize, StandardDimensions> = {
    thermal: THERMAL_DIMENSIONS_CONFIG['105'],
    small: {
        width: '59mm',
        heights: { basic: '38mm', middle: '56mm', full: '76mm' },
        topQrWidth: '22mm',
        qrBox: '17mm',
    },
    medium: {
        width: '91mm',
        heights: { basic: '48mm', middle: '68mm', full: '94mm' },
        topQrWidth: '29mm',
        qrBox: '23mm',
    },
    large: {
        width: '185mm',
        heights: { basic: '54mm', middle: '82mm', full: '112mm' },
        topQrWidth: '36mm',
        qrBox: '29mm',
    },
    adaptive: {
        width: '91mm',
        heights: { basic: '48mm', middle: '68mm', full: '94mm' },
        topQrWidth: '29mm',
        qrBox: '23mm',
    },
};
