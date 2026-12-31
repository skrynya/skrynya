import type { DirectoryFilterGroup } from './directory-filters';
import type { EntityDirectoryData } from './entity-pages';
import type { EntitySections } from './entity-sections';
import type {
    FormSchemas,
    SchemaValues,
    LogoPickerLabels,
} from './form-schema';
import type { TranslationField, TranslationValues } from './translations';

export type PersonRow = {
    id: number;
    name: string;
    href: string;
    image: string | null;
    names: {
        first_name: string;
        last_name: string;
        middle_name: string | null;
    };
    edit?: SchemaValues;
    editTranslations?: TranslationValues;
};

export type PersonContext = {
    organization: { id: number; name: string };
    canCreate: boolean;
    canEdit: boolean;
    formSchemas: FormSchemas;
    translationFields: TranslationField[];
    logoCopy: LogoPickerLabels;
};

export type PersonsIndex = PersonContext & {
    records: EntityDirectoryData<PersonRow>;
    filters: {
        search: string;
        sort: string;
        has_vehicles: boolean;
        has_items: boolean;
    };
    sorts: string[];
    filterGroups: DirectoryFilterGroup[];
};

export type PersonDetails = PersonContext &
    EntitySections & { record: PersonRow };
