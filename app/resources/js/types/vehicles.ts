import type { IconPickerCopy } from '@/components/IconPicker.vue';
import type { DirectoryFilterGroup } from '@/types/directory-filters';
import type { EntityDirectoryData } from '@/types/entity-pages';
import type { EntitySections } from '@/types/entity-sections';
import type { FormSchemas, SchemaValues } from '@/types/form-schema';
import type { TranslationField, TranslationValues } from '@/types/translations';

export type VehicleRow = {
    id: number;
    name: string;
    icon: string;
    image: string | null;
    image_header: string | null;
    vin_number: string | null;
    registration_plate: string | null;
    odometer_km?: number | null;
    brand_id?: number | null;
    brandName?: string | null;
    room_id?: number | null;
    roomName?: string | null;
    owner_person_id?: number | null;
    ownerPersonName?: string | null;
    edit?: SchemaValues;
    editTranslations?: TranslationValues;
};
export type VehicleFilters = {
    search: string;
    sort: string;
    brand_id: number | null;
    owner_person_id: number | null;
    room_id: number | null;
};
export type VehicleContext = {
    organization: { id: number; name: string };
    canCreate: boolean;
    canEdit: boolean;
    formSchemas: FormSchemas;
    translationFields: TranslationField[];
    iconCopy: IconPickerCopy;
};
export type VehiclesIndex = VehicleContext & {
    filters: VehicleFilters;
    sorts: string[];
    filterGroups: DirectoryFilterGroup[];
    vehicles: EntityDirectoryData<VehicleRow>;
};
export type VehicleShow = VehicleContext &
    EntitySections & {
        vehicle: VehicleRow & { gallery: { key: string; url: string }[] };
    };
