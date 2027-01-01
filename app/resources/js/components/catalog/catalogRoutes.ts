import * as brands from '@/routes/brands';
import * as categories from '@/routes/categories';
import * as tags from '@/routes/tags';
import * as itemTypes from '@/routes/item-types';
import * as containerTypes from '@/routes/container-types';
import * as equipmentTypes from '@/routes/equipment-types';
import type { CatalogKind } from '@/types/catalog';

export function catalogRoutes(kind: CatalogKind) {
    return {
        brands,
        categories,
        tags,
        'item-types': itemTypes,
        'container-types': containerTypes,
        'equipment-types': equipmentTypes,
    }[kind];
}
