import type { IconPickerCopy } from '@/types/icon-picker';
import type { DirectoryFilterGroup, FilterValue } from './directory-filters';
import type { EntityDirectoryData } from './entity-pages';
import type { AvatarColorMode } from './ui';
import type { EntitySections } from './entity-sections';
import type {
    FormSchemas,
    LogoPickerLabels,
    SchemaValues,
} from './form-schema';
import type { TranslationField, TranslationValues } from './translations';
import type { DeleteConfirmation } from './delete-confirmation';

export type CatalogKind =
    | 'brands'
    | 'categories'
    | 'tags'
    | 'item-types'
    | 'container-types'
    | 'equipment-types';
export type CatalogEntity =
    | 'brand'
    | 'category'
    | 'tag'
    | 'item_type'
    | 'container_type'
    | 'equipment_type';
export type CatalogRow = {
    id: number;
    name: string;
    icon: string;
    image: string | null;
    color: string | null;
    colorMode?: AvatarColorMode;
    code?: string;
    description?: string | null;
    isActive?: boolean;
    parent: { id: number; name: string } | null;
    href: string;
    stats: { key: string; label: string; icon: string; count: number }[];
    edit?: SchemaValues;
    editTranslations?: TranslationValues;
};
export type CatalogContext = {
    kind: CatalogKind;
    entity: CatalogEntity;
    icon: string;
    organization: { id: number; name: string };
    canCreate: boolean;
    canEdit: boolean;
    canDelete: boolean;
    formSchemas: FormSchemas;
    initialValues: SchemaValues;
    translationFields: TranslationField[];
    deleteDialog: DeleteConfirmation | null;
    iconCopy: IconPickerCopy;
    logoCopy: LogoPickerLabels;
};
export type CatalogFilters = Record<string, FilterValue> & {
    search: string;
    sort: string;
};
export type CatalogDirectoryProps = CatalogContext & {
    records: EntityDirectoryData<CatalogRow>;
    filters: CatalogFilters;
    sorts: string[];
    filterGroups: DirectoryFilterGroup[];
};
export type CatalogDetailProps = CatalogContext &
    EntitySections & {
        record: CatalogRow;
    };
