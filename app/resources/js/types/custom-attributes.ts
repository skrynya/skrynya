import type { SchemaValues, FormSchemas } from '@/types/form-schema';
import type { TranslationField, TranslationValues } from '@/types/translations';
import type { DeleteConfirmation } from '@/types/delete-confirmation';
import type {
    DirectoryFilterGroup,
    FilterValue,
} from '@/types/directory-filters';
import type { EntityDirectoryData } from '@/types/entity-pages';
import type { IconPickerCopy } from '@/components/IconPicker.vue';

export type CustomAttributeRow = {
    id: number;
    name: string;
    code: string;
    type: string;
    typeIcon: string;
    description: string | null;
    icon: string;
    isActive: boolean;
    isRequired: boolean;
    isFilterable: boolean;
    isSearchable: boolean;
    isGlobal: boolean;
    optionCount: number;
    edit?: SchemaValues;
    editTranslations?: TranslationValues;
};
export type AttributeFilters = Record<string, FilterValue> & {
    search: string;
    sort: string;
};
export type AttributeDirectoryProps = {
    organization: { id: number; name: string };
    canCreate: boolean;
    canEdit: boolean;
    canDelete: boolean;
    attributes: EntityDirectoryData<CustomAttributeRow>;
    filters: AttributeFilters;
    filterGroups: DirectoryFilterGroup[];
    formSchemas: FormSchemas;
    translationFields: TranslationField[];
    deleteDialog: DeleteConfirmation | null;
    iconCopy: IconPickerCopy;
};
