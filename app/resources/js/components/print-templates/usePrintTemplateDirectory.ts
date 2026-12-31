import { computed } from 'vue';
import { __ } from '@/composables/useTranslation';
import { organization } from '@/routes/print-templates';
import { useDirectoryQuery } from '@/components/directory/useDirectoryQuery';
import type { EntityDirectoryConfig } from '@/types/entity-pages';
import type { PrintTemplateDirectoryProps } from '@/types/print-templates';

export function usePrintTemplateDirectory(
    props: Pick<
        PrintTemplateDirectoryProps,
        'organization' | 'filters' | 'canCreate'
    >,
) {
    const query = useDirectoryQuery(props, (id) => organization.url(id));
    const config = computed<EntityDirectoryConfig>(() => ({
        title: __('stickers.templates'),
        description:
            __('stickers.template_subtitle') + ' · ' + props.organization.name,
        create: {
            label: __('stickers.create_template'),
            enabled: props.canCreate,
        },
        grid: 'cards',
        empty: { title: __('stickers.empty_templates'), icon: 'printer' },
    }));
    return { ...query, config };
}
