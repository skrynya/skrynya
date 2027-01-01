import type { IconPickerCopy } from '@/types/icon-picker';
import type { DimensionValue } from './measurements';
import type {
    FormSchemas,
    SchemaValues,
    LogoPickerLabels,
} from './form-schema';
import type { TranslationField, TranslationValues } from './translations';
import type { DeleteConfirmation } from './delete-confirmation';
import type { DirectoryFilterGroup, FilterValue } from './directory-filters';
import type { EntityDirectoryData } from './entity-pages';
import type { SpatialDimensions, SpatialObject, SpatialWalls } from './spatial';

export type EquipmentRow = {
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
    sectionsCount: number | null;
    href: string;
    edit?: SchemaValues;
    editTranslations?: TranslationValues;
};
export type EquipmentContext = {
    organization: { id: number; name: string };
    canCreate: boolean;
    canEdit: boolean;
    canDelete: boolean;
    canViewShelves: boolean;
    canCreateShelf: boolean;
    canEditShelf: boolean;
    canDeleteShelf: boolean;
    canEditLayout: boolean;
    formSchemas: FormSchemas;
    initialValues: SchemaValues;
    translationFields: TranslationField[];
    deleteDialog: DeleteConfirmation | null;
    logoCopy: LogoPickerLabels;
    iconCopy: IconPickerCopy;
    structureSchemas: { section: FormSchemas; shelf: FormSchemas } | null;
};
export type EquipmentShelf = {
    walls?: SpatialWalls;
    itemsCount?: number | null;
    containersCount?: number | null;
    id: number;
    name: string;
    order: number;
    dimension: SpatialDimensions;
    thickness: number | null;
    edit: SchemaValues;
    objects: SpatialObject[];
};
export type EquipmentSection = {
    id: number;
    code: string;
    name: string;
    dimension: SpatialDimensions;
    thickness: number | null;
    edit: SchemaValues;
    shelves: EquipmentShelf[];
};
export type EquipmentScene = {
    epoch: string;
    dimension: SpatialDimensions;
    thickness: number | null;
    order: 'top_to_bottom' | 'bottom_to_top';
    hasBackWall?: boolean;
    wallColor?: string | null;
    sections: EquipmentSection[];
    objects: SpatialObject[];
};
export type EquipmentDirectoryProps = EquipmentContext & {
    bulkFields?: string[];
    equipments: EntityDirectoryData<EquipmentRow>;
    filters: Record<string, FilterValue> & { search: string; sort: string };
    sorts: string[];
    filterGroups: DirectoryFilterGroup[];
};

export type EquipmentDetailProps = EquipmentContext & {
    equipment: EquipmentRow;
    activeSection: string;
    activeSurface?: string | null;
    scene: EquipmentScene | null;
    orderType: string;
    parentLabel: string | null;
};
