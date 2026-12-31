import type { StickerPalette } from '@/components/stickers/stickerPalette';
import type { PrintTemplate } from '@/components/stickers/engine/types';
import type { EntityDirectoryData } from './entity-pages';

export type PrintTemplateFilters = {
    search: string;
    entity_type: string | null;
    printer_type: string | null;
};
export type PrintTemplateDirectoryProps = {
    organization: { id: number; name: string };
    palette: StickerPalette;
    templates: EntityDirectoryData<PrintTemplate>;
    filters: PrintTemplateFilters;
    canCreate: boolean;
    canEdit: boolean;
    canDelete: boolean;
};
