import type { EquipmentShelf, EquipmentScene } from './equipment';
import type { ContainerContentRow, ContainerRow } from './containers';
import type { EntityDirectoryData } from './entity-pages';
import type { FormSchema } from './form-schema';
import type { DimensionValue } from './measurements';

export type ShelfRoute = {
    organization: number;
    equipment: number;
    shelf: number;
};
export type ShelfSection = 'information' | 'contents' | 'containers' | 'layout';
export type ShelfDetailProps = {
    organization: { id: number; name: string };
    equipment: { id: number; name: string; href: string };
    shelf: EquipmentShelf & {
        sectionName: string;
        sectionId: number;
        dimensions: DimensionValue | null;
    };
    canEditShelf: boolean;
    canManageContents: boolean;
    canManageContainers: boolean;
    canEditLayout: boolean;
    schema: FormSchema | null;
    activeSection: ShelfSection;
    sections: ShelfSection[];
    itemsCount: number | null;
    containersCount: number | null;
    contents: EntityDirectoryData<ContainerContentRow> | null;
    containers: EntityDirectoryData<ContainerRow> | null;
    scene: EquipmentScene | null;
};
