import type { DimensionValue } from '@/types/measurements';
import type { TranslationField, TranslationValues } from '@/types/translations';
import type { FormSchemas, SchemaValues } from '@/types/form-schema';
import type { DeleteConfirmation } from '@/types/delete-confirmation';
import type { DirectoryPage } from '@/types/ui';
import type { DirectoryFilterGroup } from '@/types/directory-filters';
import type { IconPickerCopy } from '@/components/IconPicker.vue';

export type RoomSort =
    | 'number-asc'
    | 'number-desc'
    | 'name-asc'
    | 'name-desc'
    | 'newest'
    | 'oldest'
    | 'equipments-count'
    | 'containers-count'
    | 'items-count';
export type RoomFilters = {
    search: string;
    location_id: number | null;
    floor_id: number | null;
    sort: RoomSort;
    status: 'active' | 'inactive' | null;
    is_default: boolean;
    has_equipments: boolean;
    has_containers: boolean;
    has_items: boolean;
    has_vehicles: boolean;
};
export type RoomRow = {
    id: number;
    organizationId: number;
    floorId: number;
    floorName: string;
    locationId: number;
    locationName: string;
    name: string;
    number: number | null;
    icon: string;
    url: string;
    description: string | null;
    dimension: DimensionValue | null;
    isActive: boolean;
    isDefault: boolean;
    image: string | null;
    imageHeader: string | null;
    equipmentsCount: number | null;
    containersCount: number | null;
    itemsCount: number | null;
    vehiclesCount: number | null;
    edit?: SchemaValues;
    editTranslations?: TranslationValues;
};
export type RoomContext = {
    organization: { id: number; name: string };
    floorOptions: {
        id: number;
        locationId: number;
        name: string;
        label: string;
        image: string | null;
    }[];
    canCreate: boolean;
    canEdit: boolean;
    canDelete: boolean;
    canViewEquipments: boolean;
    canViewContainers: boolean;
    canViewItems: boolean;
    canViewVehicles: boolean;
    formSchemas: FormSchemas;
    translationFields: TranslationField[];
    deleteDialog: DeleteConfirmation | null;
    iconCopy: IconPickerCopy;
};
export type RoomDirectoryProps = RoomContext & {
    rooms: DirectoryPage & { data: RoomRow[]; total: number };
    filters: RoomFilters;
    filterGroups: DirectoryFilterGroup[];
};
