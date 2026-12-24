import type { FormSchema, SchemaValue } from '@/types/form-schema';
import type { TranslationField, TranslationValues } from '@/types/translations';

export type ReferenceEdit = {
    values: Record<string, SchemaValue>;
    translations: TranslationValues;
};
export type ReferenceEditSchema = FormSchema & {
    translations: TranslationField[];
};
export type ReferenceSort = 'name-asc' | 'name-desc' | 'newest' | 'oldest';
export type ReferenceRow = {
    id: number;
    edit?: ReferenceEdit;
    name: string;
    code?: string | null;
    flag?: string;
    icon?: string;
    active?: boolean;
    description?: string | null;
    details?: Record<string, string | null>;
};

export type ReferencePage = {
    data: ReferenceRow[];
    total: number;
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};
