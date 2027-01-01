import type { DimensionValue } from './measurements';
import type { ItemRow } from './items';
import type { DeleteConfirmation } from './delete-confirmation';
import type { FormSchema, LogoPickerLabels, SchemaValues } from './form-schema';
import type { EntityDirectoryData } from './entity-pages';
import type { DirectoryFilterGroup, FilterValue } from './directory-filters';

export type SerialRow = {
    id: number;
    serial_number: string;
    status: string;
    statusIcon: string;
    image: string | null;
    dimension: DimensionValue | null;
    isAttached: boolean;
    canRemove: boolean;
    location: { label: string; icon: string } | null;
    bundleItemId: number | null;
    bundleInstanceId: number | null;
    item: { id: number; name: string; image: string | null };
    href: string;
};
export type SerialContext = {
    organization: { id: number; name: string };
    canCreate: boolean;
    canEdit: boolean;
    canDelete: boolean;
    canViewAttributes: boolean;
    formSchema: FormSchema | null;
    initialValues: SchemaValues;
    deleteDialog: DeleteConfirmation | null;
    logoCopy: LogoPickerLabels;
};
export type SerialIndex = SerialContext & {
    bulkFields?: string[];
    bulkSchema: FormSchema | null;
    records: EntityDirectoryData<SerialRow>;
    filters: Record<string, FilterValue> & { search: string; sort: string };
    sorts: string[];
    filterGroups: DirectoryFilterGroup[];
};
export type SerialDetail = SerialContext & {
    record: SerialRow;
    attributes: ItemRow['attributes'];
};
