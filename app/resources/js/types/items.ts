import type { SchemaField } from '@/types/form-schema';
import type { IconPickerCopy } from '@/types/icon-picker';
import type { DirectoryFilterGroup, FilterValue } from './directory-filters';
import type { EntityDirectoryData } from './entity-pages';
import type {
    FormSchemas,
    LogoPickerLabels,
    SchemaValues,
} from './form-schema';
import type { TranslationField, TranslationValues } from './translations';
import type { DeleteConfirmation } from './delete-confirmation';
import type { DimensionValue } from './measurements';

export type BundleMode = 'virtual' | 'physical';
export type BundleDetail = {
    mode: BundleMode;
    components: {
        item_id: number;
        name: string;
        quantity: string;
        stock: string;
        href: string;
        serialized: boolean;
    }[];
    tracked: boolean;
    instances: {
        id: number;
        placed: boolean;
        serials: { id: number; item_id: number; serial_number: string }[];
    }[];
    has_more_instances: boolean;
    available: number;
    assemble_limit: number;
    disassemble_limit: number;
};
export type VariantAxis = {
    id: number;
    code: string;
    label: string;
    type: string;
};
export type VariantGroupOption = {
    id: number;
    name: string;
    axis_ids: number[];
};
export type VariantGroup = VariantGroupOption & {
    axes: VariantAxis[];
    variants: {
        id: number;
        name: string;
        values: Record<string, unknown>;
        displayValues?: Record<string, string>;
    }[];
};

export type ItemRow = {
    id: number;
    organizationId?: number;
    name: string;
    description: string | null;
    icon: string;
    image: string | null;
    imageHeader: string | null;
    ean: string | null;
    quantity: string;
    bundleMode: BundleMode | null;
    variantGroupId: number | null;
    unit: string | null;
    brand: string | null;
    brandAvatar?: {
        icon: string | null;
        color: string | null;
        image: string | null;
    } | null;
    itemType: string | null;
    country: string | null;
    countryFlag?: string | null;
    categoryNames: string[];
    tagNames: string[];
    dimension: DimensionValue | null;
    expiresAt: string | null;
    batchNumber: string | null;
    href: string;
    attributes: {
        code: string;
        name: string;
        icon: string;
        value: unknown;
        displayValue?: string;
        displayOptions?: {
            value: string;
            label: string;
            icon: string | null;
            color: string | null;
            foregroundColor: string | null;
        }[];
        flag?: string;
    }[];
    canQuickPlace?: boolean;
    manualAttributeIds?: number[];
    edit?: SchemaValues;
    editTranslations?: TranslationValues;
};
export type ItemCardRow = Pick<
    ItemRow,
    | 'organizationId'
    | 'id'
    | 'name'
    | 'description'
    | 'icon'
    | 'image'
    | 'imageHeader'
    | 'ean'
    | 'quantity'
    | 'bundleMode'
    | 'variantGroupId'
    | 'unit'
    | 'brand'
    | 'brandAvatar'
    | 'itemType'
    | 'href'
>;
export type ItemContext = {
    organization: { id: number; name: string };
    icon: string;
    canCreate: boolean;
    canEdit: boolean;
    canDelete: boolean;
    canViewRooms: boolean;
    canViewSerialNumbers: boolean;
    formSchemas: FormSchemas;
    manualAttributeFields?: SchemaField[];
    initialValues: SchemaValues;
    translationFields: TranslationField[];
    deleteDialog: DeleteConfirmation | null;
    iconCopy: IconPickerCopy;
    logoCopy: LogoPickerLabels;
};
export type PlacementDestination = 'room' | 'container' | 'equipment' | 'shelf';
export type ItemDirectoryProps = ItemContext & {
    bulkFields?: string[];
    quickPlacement?: Partial<Record<PlacementDestination, boolean>>;
    records: EntityDirectoryData<ItemRow>;
    filters: Record<string, FilterValue> & { search: string; sort: string };
    sorts: string[];
    filterGroups: DirectoryFilterGroup[];
    canPrepareContainer?: boolean;
    containerDraftIds?: number[];
};
export type ItemDetailProps = ItemContext & {
    equipmentPlacements?: {
        bundleInstanceId?: number | null;
        id: number;
        name: string;
        placementId: number;
        quantity: string;
        href: string;
    }[];
    record: ItemRow;
    bundle: BundleDetail | null;
    canManageBundleSerials: boolean;
    bundleInstanceOptions: {
        value: number;
        label: string;
        disabled: boolean;
    }[];
    variantGroup: VariantGroup | null;
    canManageVariants: boolean;
    variantGroups: VariantGroupOption[];
    variantAxes: VariantAxis[];
    containers?: {
        id: number;
        placementId: number;
        name: string;
        quantity: string;
        href: string;
    }[];
    rooms: {
        id: number;
        placementId: number;
        serialNumberId: number | null;
        bundleInstanceId: number | null;
        name: string;
        path: string;
        quantity: string;
        href: string;
    }[];
    canPlace: boolean;
    gallery: { key: string; url: string }[];
    galleryLimit: number;
    canAddSerial: boolean;
    canRemoveSerial: boolean;
    serialized: boolean;
    allowsFractionalQuantity: boolean;
    roomOptions: { value: number; label: string; disabled: boolean }[];
    serialOptions: { value: number; label: string; disabled: boolean }[];
    serials: EntityDirectoryData<{
        id: number;
        serial_number: string;
        status: string;
        bundle_instance_id: number | null;
        bundle_item_id: number | null;
    }> | null;
};
