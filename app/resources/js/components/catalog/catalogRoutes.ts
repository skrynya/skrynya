import * as brands from '@/routes/brands';
import * as categories from '@/routes/categories';
import * as tags from '@/routes/tags';
import type { CatalogKind } from '@/types/catalog';

export function catalogRoutes(kind: CatalogKind) {
    return { brands, categories, tags }[kind];
}
