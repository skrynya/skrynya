import { show } from '@/routes/equipments/shelves';
import { organization as equipmentIndex } from '@/routes/equipments';
import type {
    ShelfDetailProps,
    ShelfRoute,
    ShelfSection,
} from '@/types/shelves';
import type {
    EntityDetailsConfig,
    EntityInformationEntry,
} from '@/types/entity-pages';

type Translate = (key: string) => string;
type ShelfIdentity = Pick<
    ShelfDetailProps,
    'organization' | 'equipment' | 'shelf'
>;
type ShelfNavigation = ShelfIdentity &
    Pick<
        ShelfDetailProps,
        | 'canEditShelf'
        | 'activeSection'
        | 'sections'
        | 'itemsCount'
        | 'containersCount'
    >;

const sections: Record<ShelfSection, { label: string; icon: string }> = {
    information: { label: 'equipment.information', icon: 'info' },
    contents: { label: 'equipment.contents', icon: 'package' },
    containers: { label: 'container.title', icon: 'box' },
    layout: { label: 'equipment.layout', icon: 'box-select' },
};

export function shelfRoute(props: ShelfIdentity): ShelfRoute {
    return {
        organization: props.organization.id,
        equipment: props.equipment.id,
        shelf: props.shelf.id,
    };
}

export function shelfDetailConfig(
    props: ShelfNavigation,
    translate: Translate,
): EntityDetailsConfig {
    const target = shelfRoute(props);
    const { shelf, equipment } = props;
    const entries = props.sections.map((key) => ({
        key,
        label: translate(sections[key].label),
        icon: sections[key].icon,
        count:
            key === 'contents'
                ? props.itemsCount
                : key === 'containers'
                  ? props.containersCount
                  : null,
        href: show.url(target, { query: { section: key } }),
    }));
    return {
        title: shelf.name,
        backLabel: equipment.name,
        backHref: equipment.href,
        wide: true,
        hero: {
            icon: 'shelving-unit',
            fallback: 'shelving-unit',
            breadcrumbs: [
                {
                    title: translate('equipment.title'),
                    href: equipmentIndex.url(props.organization.id),
                },
                { title: equipment.name, href: equipment.href },
                { title: shelf.name, href: show.url(target) },
            ],
        },
        actions: { canEdit: props.canEditShelf, canDelete: false },
        sections: {
            kind: 'custom',
            layout: 'sidebar',
            label: translate('equipment.shelf'),
            active: entries.some((entry) => entry.key === props.activeSection)
                ? props.activeSection
                : (entries[0]?.key ?? null),
            entries,
        },
    };
}

export function shelfInformationFields(
    { equipment, shelf }: Pick<ShelfDetailProps, 'equipment' | 'shelf'>,
    translate: Translate,
): EntityInformationEntry[] {
    return [
        {
            key: 'equipment',
            label: translate('equipment.title'),
            value: equipment.name,
            icon: 'archive',
        },
        {
            key: 'section',
            label: translate('equipment.section_name'),
            value: shelf.sectionName,
            icon: 'layers',
        },
        {
            key: 'order',
            label: translate('equipment.position'),
            value: String(shelf.order),
            icon: 'hash',
        },
        {
            key: 'thickness',
            label: translate('equipment.thickness_mm'),
            value: shelf.thickness == null ? null : String(shelf.thickness),
            icon: 'ruler',
        },
    ];
}
