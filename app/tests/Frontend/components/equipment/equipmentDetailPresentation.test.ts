import { describe, expect, it } from 'vite-plus/test';
import {
    equipmentDetailConfig,
    equipmentInformationFields,
} from '@/components/equipment/equipmentDetailPresentation';
import type { EquipmentRow } from '@/types/equipment';

const row: EquipmentRow = {
    id: 20,
    name: 'Cabinet',
    code: 'CAB-20',
    type: 'Cabinet type',
    icon: 'archive',
    color: '#ffd478',
    image: '/image.webp',
    imageHeader: '/header.webp',
    dimension: null,
    sectionsCount: 2,
    href: '/equipments/10/20',
};
const data = {
    equipment: row,
    organization: { id: 10, name: 'Organization' },
    canViewShelves: true,
    canEdit: true,
    canDelete: false,
    activeSection: 'layout',
    parentLabel: 'Room',
    orderType: 'top_to_bottom',
};
const t = (key: string) => key;

describe('equipment detail presentation', () => {
    it('keeps cover, breadcrumbs, permissions and organization-scoped destinations', () => {
        const config = equipmentDetailConfig(data, t);
        expect(config.title).toBe('Cabinet');
        expect(config.hero).toMatchObject({
            cover: '/header.webp',
            image: '/image.webp',
            color: '#ffd478',
            breadcrumbs: [
                { title: 'equipment.title', href: { url: '/equipments/10' } },
                { title: 'Cabinet', href: '/equipments/10/20' },
            ],
        });
        expect(config.actions).toEqual({ canEdit: true, canDelete: false });
        expect(config.sections).toMatchObject({
            kind: 'custom',
            layout: 'sidebar',
            active: 'layout',
            entries: [
                {
                    key: 'information',
                    href: '/equipments/10/20?section=information',
                },
                {
                    key: 'structure',
                    href: '/equipments/10/20?section=structure',
                },
                { key: 'layout', href: '/equipments/10/20?section=layout' },
            ],
        });
    });
    it('omits forbidden structure navigation and falls back to information, but retains layout', () => {
        expect(
            equipmentDetailConfig(
                {
                    ...data,
                    canViewShelves: false,
                    activeSection: 'structure',
                },
                t,
            ).sections,
        ).toMatchObject({
            active: 'information',
            entries: [{ key: 'information' }, { key: 'layout' }],
        });
    });
    it('retains localized order and available fields without empty type or parent rows', () => {
        expect(equipmentInformationFields(data, t)).toMatchObject([
            { key: 'code', value: 'CAB-20', icon: 'hash' },
            { key: 'type', value: 'Cabinet type', icon: 'archive' },
            { key: 'parent', value: 'Room', icon: 'map-pin' },
            {
                key: 'order',
                value: 'equipment.top_to_bottom',
                icon: 'list-ordered',
            },
        ]);
        expect(
            equipmentInformationFields(
                {
                    ...data,
                    parentLabel: null,
                    equipment: { ...row, type: null },
                },
                t,
            ).map((field) => field.key),
        ).toEqual(['code', 'order']);
    });
});
