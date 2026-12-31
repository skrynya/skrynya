export type PrinterType = 'standard' | 'thermal';
export type ColorSchema = 'monochrome' | 'type_colored';
export type StickerSize = 'small' | 'medium' | 'large' | 'thermal' | 'adaptive';
export type StickerVariant =
    | 'basic'
    | 'middle'
    | 'full'
    | 'qr_only'
    | 'adaptive';
export type QrOnlyCount = '12' | '24' | '40' | '70' | 'thermal';
export type QrQuantityMode = 'full' | 'half' | 'custom';
export type ImagePosition = 'left' | 'right' | 'top';
export type ImagePrintTarget = 'both' | 'model' | 'items';

export type BarcodeType = 'qr' | 'code128' | 'both';
export type ThermalRollSize = '105' | '58x40' | '58x30' | '100x50' | '100x150';
export type SheetTemplateId =
    | 'standard_cut'
    | 'avery_3474'
    | 'avery_l7163'
    | 'avery_l7166'
    | 'avery_l7169'
    | 'herma_4200'
    | 'herma_4676';

export interface VisibleFields {
    title: boolean;
    code: boolean;
    quantity: boolean;
    location: boolean;
    date: boolean;
    parent: boolean;
}

export const DEFAULT_VISIBLE_FIELDS: VisibleFields = {
    title: true,
    code: true,
    quantity: true,
    location: true,
    date: true,
    parent: true,
};

export interface DetailedChildContainer {
    id: number | string;
    code: string;
    name?: string;
    type?: string;
    itemsCount?: number;
    items?: DetailedContainedItem[];
    image?: string | null;
}

export interface DetailedContainedItem {
    id: number | string;
    name: string;
    code?: string;
    serial_number?: string;
    ean?: string;
    quantity: number | string;
    unit?: string;
    type?: string;
    image?: string | null;
}

export interface DetailedContents {
    containers: DetailedChildContainer[];
    totalContainersCount: number;
    items: DetailedContainedItem[];
    totalItemsCount: number;
}

export interface PrintableEntity {
    id: string | number;
    type:
        | 'item'
        | 'container'
        | 'equipment'
        | 'shelf'
        | 'room'
        | 'location'
        | 'floor'
        | 'serial_number';
    title: string;
    code: string;
    url: string;
    entity: any;
    parentInfo?: string;
    image?: string | null;
    copies?: number;
    sourceRecordKey?: string;
    variantOverride?: StickerVariant;
    sizeOverride?: StickerSize;
    qrCountOverride?: QrOnlyCount;
    barcodeTypeOverride?: BarcodeType;
    labelOverride?: string;
}

export interface ModelTheme {
    primaryColor: string;
    bgColor: string;
    borderColor: string;
    badgeBg: string;
    badgeText: string;
    headerBorder: string;
    headerText: string;
    bulletColor: string;
    bgClass: string;
    borderClass: string;
    badgeClass: string;
    headerBorderClass: string;
    textClass: string;
}

export type QrMap = Record<string, { svg: string; dataUri: string }>;

export interface StickerOption<V extends string | boolean = string> {
    value: V;
    label: string;
    icon: string;
    sublabel?: string;
    iconClass?: string;
}

export interface PrintTemplateItemConfig {
    id: string;
    label?: string;
    variant: StickerVariant;
    size: StickerSize;
    qr_count?: QrOnlyCount | null;
    copies: number;
    barcode_type?: BarcodeType;
}

export interface PrintTemplate {
    id: number | string;
    owner_id?: number | null;
    user_id?: number | null;
    name: string;
    description?: string | null;
    entity_types?: string[];
    entity_type?: string;
    printer_type: PrinterType;
    sheet_template?: SheetTemplateId | string;
    thermal_roll_size?: ThermalRollSize | string | null;
    color_schema: ColorSchema;
    barcode_type: BarcodeType;
    options?: {
        show_ean?: boolean;
        show_image?: boolean;
        image_position?: ImagePosition;
        image_print_target?: ImagePrintTarget;
        visible_fields?: VisibleFields;
        custom_footer_note?: string;
        auto_fill_sheet?: boolean;
        accent_colors?: Partial<Record<PrintableEntity['type'], string | null>>;
    } | null;
    items_config: PrintTemplateItemConfig[];
    is_default: boolean;
    is_system: boolean;
    created_at?: string;
    updated_at?: string;
}
