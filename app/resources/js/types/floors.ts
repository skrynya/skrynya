import type { TranslationField, TranslationValues } from '@/types/translations';
import type { FormSchemas, SchemaValues } from '@/types/form-schema';
import type { DeleteConfirmation } from '@/types/delete-confirmation';
import type { DirectoryPage } from '@/types/ui';
import type { DirectoryFilterGroup } from '@/types/directory-filters';

export type FloorSection = 'rooms' | 'equipments' | 'containers';
export type FloorFilters = {
    search: string;
    location_id: number | null;
    sort: 'number-asc' | 'number-desc' | 'newest' | 'oldest';
    has_rooms: boolean;
    has_equipments: boolean;
    has_containers: boolean;
};
export type FloorRow = {
    id: number;
    organizationId: number;
    locationId: number;
    locationName: string;
    name: string;
    number: number;
    image: string | null;
    imageHeader: string | null;
    roomsCount: number | null;
    equipmentsCount: number | null;
    containersCount: number | null;
    createdAt: string | null;
    updatedAt: string | null;
    edit?: SchemaValues;
    editTranslations?: TranslationValues;
};
export type FloorPage<T> = DirectoryPage & { data: T[]; total: number };
export type FloorContext = {
    organization: { id: number; name: string };
    locationOptions: { id: number; name: string }[];
    canCreate: boolean;
    canEdit: boolean;
    canDelete: boolean;
    canViewRooms: boolean;
    canViewEquipments: boolean;
    canViewContainers: boolean;
    formSchemas: FormSchemas;
    translationFields: TranslationField[];
    deleteDialog: DeleteConfirmation | null;
};
export type FloorDirectoryProps = FloorContext & {
    floors: FloorPage<FloorRow>;
    filters: FloorFilters;
    filterGroups: DirectoryFilterGroup[];
};
export type FloorChild = { id: number; name: string; icon: string | null };
