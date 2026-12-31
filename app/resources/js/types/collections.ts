import type { DirectoryFilterGroup } from './directory-filters';
import type { EntityDirectoryData } from './entity-pages';
import type {
    FormSchemas,
    SchemaValues,
    LogoPickerLabels,
} from './form-schema';
import type { TranslationField, TranslationValues } from './translations';
import type { DeleteConfirmation } from './delete-confirmation';

export type CollectionRow = {
    id: number;
    name: string;
    code: string | null;
    description: string | null;
    icon: string;
    color: string | null;
    image: string | null;
    imageHeader: string | null;
    isActive: boolean;
    itemsCount: number | null;
    href: string;
    edit?: SchemaValues;
    editTranslations?: TranslationValues;
};
export type CollectionItem = {
    id: number;
    name: string;
    icon: string;
    image: string | null;
    href: string;
    position?: number;
};
export type CollectionItemsPage = EntityDirectoryData<CollectionItem> & {
    per_page: number;
};
export type CollectionContext = {
    organization: { id: number; name: string };
    canCreate: boolean;
    canEdit: boolean;
    canDelete: boolean;
    canViewItems: boolean;
    canManageItems: boolean;
    formSchemas: FormSchemas;
    translationFields: TranslationField[];
    deleteConfirmation: DeleteConfirmation | null;
    logoCopy: LogoPickerLabels;
};
export type CollectionsIndex = CollectionContext & {
    records: EntityDirectoryData<CollectionRow>;
    filters: {
        search: string;
        sort: string;
        status: string | null;
        has_items: boolean;
    };
    sorts: string[];
    filterGroups: DirectoryFilterGroup[];
};
export type CollectionShow = CollectionContext & {
    record: CollectionRow;
    items: CollectionItemsPage | null;
};
