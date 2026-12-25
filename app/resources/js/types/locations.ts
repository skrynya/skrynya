import type {
    FormSchema,
    FormSchemas,
    SchemaValues,
} from '@/types/form-schema';
import type { TranslationField, TranslationValues } from '@/types/translations';
import type { DeleteConfirmation } from '@/types/delete-confirmation';
import type { IconPickerCopy } from '@/components/IconPicker.vue';
import type { DirectoryPage } from '@/types/ui';
import type { DirectoryFilterGroup } from '@/types/directory-filters';

export type LocationType = 'internal' | 'external';
export type LocationSort =
    | 'newest'
    | 'oldest'
    | 'name-asc'
    | 'name-desc'
    | 'code-asc'
    | 'code-desc'
    | 'floors-count'
    | 'rooms-count';
export type LocationFilters = {
    search: string;
    type: LocationType | null;
    status: 'active' | 'inactive' | null;
    has_floors: boolean;
    has_rooms: boolean;
    sort: LocationSort;
};
export type LocationRow = {
    id: number;
    organizationId: number;
    name: string;
    code: string;
    type: LocationType;
    icon: string;
    address: string | null;
    description: string | null;
    isActive: boolean;
    image: string | null;
    imageHeader: string | null;
    floorsCount: number | null;
    roomsCount: number | null;
    createdAt: string | null;
    updatedAt: string | null;
    edit?: { values: SchemaValues; translations: TranslationValues };
};
export type FloorRow = {
    id: number;
    name: string;
    number: number;
    roomsCount: number | null;
};
export type LocationPage<T> = DirectoryPage & { data: T[]; total: number };
export type LocationCapabilities = {
    canCreate: boolean;
    canEdit: boolean;
    canDelete: boolean;
    canViewFloors: boolean;
    canViewRooms: boolean;
    canCreateFloor: boolean;
};
export type LocationContext = LocationCapabilities & {
    organization: { id: number; name: string };
    formSchemas: FormSchemas;
    floorSchema: FormSchema | null;
    floorTranslationFields: TranslationField[];
    translationFields: TranslationField[];
    deleteDialog: DeleteConfirmation | null;
    iconCopy: IconPickerCopy;
};
export type LocationCounts = Record<
    | 'total'
    | 'active'
    | 'inactive'
    | 'internal'
    | 'external'
    | 'has_floors'
    | 'has_rooms',
    number | null
>;

export type LocationDirectoryProps = LocationContext & {
    locations: LocationPage<LocationRow>;
    filters: LocationFilters;
    counts: LocationCounts;
    filterGroups: DirectoryFilterGroup[];
};
