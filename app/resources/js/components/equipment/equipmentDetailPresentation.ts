import { organization, show } from '@/routes/equipments';
import type { EquipmentDetailProps } from '@/types/equipment';
import type {
    EntityDetailsConfig,
    EntityInformationEntry,
} from '@/types/entity-pages';

type Translate = (key: string) => string;
type DetailHeaderData = Pick<
    EquipmentDetailProps,
    | 'equipment'
    | 'organization'
    | 'canEdit'
    | 'canDelete'
    | 'canViewShelves'
    | 'activeSection'
>;

const sections = [
    { key: 'information', label: 'equipment.information', icon: 'info' },
    { key: 'structure', label: 'equipment.structure', icon: 'layers' },
    { key: 'layout', label: 'equipment.layout', icon: 'box' },
] as const;

export function equipmentDetailConfig(
    props: DetailHeaderData,
    translate: Translate,
): EntityDetailsConfig {
    const { equipment } = props;
    const backHref = organization(props.organization.id);
    const entries = sections
        .filter((entry) => entry.key !== 'structure' || props.canViewShelves)
        .map((entry) => ({
            ...entry,
            label: translate(entry.label),
            href: show.url(
                {
                    organization: props.organization.id,
                    equipment: equipment.id,
                },
                { query: { section: entry.key } },
            ),
        }));
    return {
        title: equipment.name,
        backLabel: translate('equipment.title'),
        backHref,
        wide: true,
        hero: {
            image: equipment.image,
            cover: equipment.imageHeader,
            icon: equipment.icon,
            color: equipment.color,
            fallback: 'archive',
            breadcrumbs: [
                { title: translate('equipment.title'), href: backHref },
                { title: equipment.name, href: equipment.href },
            ],
        },
        actions: { canEdit: props.canEdit, canDelete: props.canDelete },
        sections: {
            kind: 'custom',
            layout: 'sidebar',
            label: translate('equipment.title'),
            active: entries.some((entry) => entry.key === props.activeSection)
                ? props.activeSection
                : 'information',
            entries,
        },
    };
}

export function equipmentInformationFields(
    props: Pick<
        EquipmentDetailProps,
        'equipment' | 'parentLabel' | 'orderType'
    >,
    translate: Translate,
): EntityInformationEntry[] {
    return [
        {
            key: 'code',
            label: translate('equipment.code'),
            value: props.equipment.code,
            icon: 'hash',
        },
        {
            key: 'type',
            label: translate('equipment.type'),
            value: props.equipment.type,
            icon: props.equipment.icon,
        },
        {
            key: 'parent',
            label: translate('container.parent'),
            value: props.parentLabel,
            icon: 'map-pin',
        },
        {
            key: 'order',
            label: translate('equipment.order_type'),
            value: translate('equipment.' + props.orderType),
            icon: 'list-ordered',
        },
    ].filter((entry) => entry.value);
}
