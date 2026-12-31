import type {
    BarcodeType,
    ColorSchema,
    ImagePosition,
    ImagePrintTarget,
    QrMap,
    QrOnlyCount,
    QrQuantityMode,
    SheetTemplateId,
    StickerSize,
    StickerVariant,
    ThermalRollSize,
    VisibleFields,
} from './types';

/**
 * User-selected options that drive sticker print output.
 */
export interface PrintOptions {
    variant: StickerVariant;
    size: StickerSize;
    qrCount: QrOnlyCount;
    qrQuantityMode?: QrQuantityMode;
    qrCustomCount?: number;
    colorSchema: ColorSchema;
    showEan: boolean;
    showImage?: boolean;
    imagePosition?: ImagePosition;
    imagePrintTarget?: ImagePrintTarget;
    qrMap: QrMap;
    printDate: string;
    accentColors?: Record<string, string>;
    barcodeType?: BarcodeType;
    thermalRollSize?: ThermalRollSize;
    sheetTemplate?: SheetTemplateId;
    startOffset?: number;
    skippedSlots?: number[];
    visibleFields?: VisibleFields;
    customFooterNote?: string;
    autoFillSheet?: boolean;
}

/**
 * Physical dimensions and boolean flags derived from the selected options.
 */
export interface StickerLayout {
    isQrOnly: boolean;
    isThermal: boolean;
    isSmall: boolean;
    isLarge: boolean;
    isBasic: boolean;
    isFull: boolean;
    isColored: boolean;
    stickerWidth: string;
    stickerHeight: string;
    topQrWidth: string;
    qrBoxSize: string;
    nestedItemsLimit: number;
    qrCopiesPerModel: number;
    barcodeType: BarcodeType;
    visibleFields: VisibleFields;
    customFooterNote?: string;
    sheetTemplate?: SheetTemplateId;
    thermalRollSize?: ThermalRollSize;
}

export type PrintContext = StickerLayout & PrintOptions;
