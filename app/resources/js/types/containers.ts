import type {
    FormSchemas,
    SchemaValues,
    LogoPickerLabels,
} from './form-schema';
import type { TranslationField, TranslationValues } from './translations';
import type { DeleteConfirmation } from './delete-confirmation';
import type { ItemCardRow } from './items';
import type { SpatialSurface } from './spatial';
import type { DimensionValue } from './measurements';
import type { EntityDirectoryData } from './entity-pages';
import type { DirectoryFilterGroup, FilterValue } from './directory-filters';

export type ContainerRow = {
    id: number;
    organizationId?: number;
    name: string;
    code: string;
    type: string | null;
    icon: string;
    color: string | null;
    image: string | null;
    imageHeader: string | null;
    dimension: DimensionValue | null;
    isActive: boolean;
    itemsCount: number | null;
    childrenCount: number;
    parentLabel?: string | null;
    href: string;
    edit?: SchemaValues;
    editTranslations?: TranslationValues;
};
export type ContainerContext = {
    organization: { id: number; name: string };
    canCreate: boolean;
    canEdit: boolean;
    canDelete: boolean;
    canViewItems: boolean;
    canManageContents: boolean;
    formSchemas: FormSchemas;
    initialValues: SchemaValues;
    translationFields: TranslationField[];
    deleteDialog: DeleteConfirmation | null;
    logoCopy: LogoPickerLabels;
};
export type ContainerDirectoryProps = ContainerContext & {
    bulkFields?: string[];
    records: EntityDirectoryData<ContainerRow>;
    canPrepareContainer?: boolean;
    containerDraftCount?: number;
    filters: Record<string, FilterValue> & { search: string; sort: string };
    sorts: string[];
    filterGroups: DirectoryFilterGroup[];
};
export type ContainerContentRow = ItemCardRow & {
    placementId: number;
    canRemove: boolean;
    canEditQuantity?: boolean;
    fractional?: boolean;
    serialNumberId?: number | null;
    serialNumber?: string | null;
    bundleInstanceId?: number | null;
    sourceContainer?: { id: number; name: string; code: string; href: string };
};
export type ContainerDetailProps = ContainerContext & {
    record: ContainerRow;
    contents: EntityDirectoryData<ContainerContentRow> | null;
    children: EntityDirectoryData<ContainerRow> | null;
    allContents: EntityDirectoryData<ContainerContentRow> | null;
    allItemsCount: number | null;
    activeSection:
        | 'overview'
        | 'contents'
        | 'children'
        | 'all_contents'
        | 'layout';
    canVisualize: boolean;
    visualization: (SpatialSurface & { epoch: string }) | null;
    canAddContents: boolean;
};
export type DraftRow = {
    id: number;
    name: string;
    available: string;
    fractional: boolean;
    serialized: boolean;
    tracked: boolean;
    eligible: boolean;
    card?: ItemCardRow | null;
    blockedReason?: string | null;
    choices: { id: number; label: string }[];
    unit: string | null;
};
export type DraftLine = {
    item_id: number;
    quantity: string;
    serial_ids: number[];
    bundle_instance_ids: number[];
};
