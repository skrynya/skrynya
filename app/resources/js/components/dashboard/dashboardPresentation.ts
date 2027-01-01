import * as items from '@/routes/items';
import * as containers from '@/routes/containers';
import * as equipments from '@/routes/equipments';
import * as serials from '@/routes/serial-numbers';
import * as locations from '@/routes/locations';
import * as floors from '@/routes/floors';
import * as rooms from '@/routes/rooms';
import * as persons from '@/routes/persons';
import * as vehicles from '@/routes/vehicles';
import * as collections from '@/routes/item-collections';
import * as brands from '@/routes/brands';
import * as categories from '@/routes/categories';
import * as tags from '@/routes/tags';
import * as attributes from '@/routes/custom-attributes';
import * as itemTypes from '@/routes/item-types';
import * as containerTypes from '@/routes/container-types';
import * as equipmentTypes from '@/routes/equipment-types';
import type { DashboardPoint } from '@/types/dashboard';

const directories = {
    items,
    containers,
    equipments,
    serial_numbers: serials,
    locations,
    floors,
    rooms,
    persons,
    vehicles,
    item_collections: collections,
    brands,
    categories,
    tags,
    custom_attributes: attributes,
    item_types: itemTypes,
    container_types: containerTypes,
    equipment_types: equipmentTypes,
};
const icons: Record<string, string> = {
    items: 'package',
    containers: 'box',
    equipments: 'archive',
    serial_numbers: 'scan-line',
    locations: 'map-pin',
    floors: 'layers',
    rooms: 'door-open',
    shelfs: 'panel-top',
    persons: 'users',
    vehicles: 'car',
    item_collections: 'library-big',
    brands: 'bookmark',
    categories: 'folder',
    tags: 'tag',
    custom_attributes: 'sliders-horizontal',
    item_types: 'layers',
    container_types: 'boxes',
    equipment_types: 'archive',
};
export function dashboardIcon(key: string): string {
    return icons[key] ?? 'package';
}
export function directoryHref(key: string, org: number): string | null {
    const directory = directories[key as keyof typeof directories];
    return directory?.organization.url(org) ?? null;
}
export function eventHref(key: string, org: number, id: number): string | null {
    switch (key) {
        case 'items':
            return items.show.url([org, id]);
        case 'containers':
            return containers.showId.url([org, id]);
        case 'equipments':
            return equipments.show.url([org, id]);
        case 'serial_numbers':
            return serials.show.url([org, id]);
        case 'locations':
            return locations.show.url([org, id]);
        case 'floors':
            return floors.show.url([org, id]);
        case 'rooms':
            return rooms.show.url([org, id]);
        case 'persons':
            return persons.show.url([org, id]);
        case 'vehicles':
            return vehicles.show.url([org, id]);
        case 'item_collections':
            return collections.show.url([org, id]);
        default:
            return directoryHref(key, org);
    }
}
export function alertHref(
    key: string,
    entity: string,
    org: number,
): string | null {
    if (key === 'missing_barcode')
        return items.organization.url(org, { query: { barcode: 'no' } });
    if (key === 'serial_maintenance')
        return serials.organization.url(org, {
            query: { status: 'maintenance' },
        });
    if (key === 'inactive_containers')
        return containers.organization.url(org, {
            query: { status: 'inactive' },
        });
    return directoryHref(entity, org);
}
export function dailyBars(series: DashboardPoint[], width = 300, height = 58) {
    const max = Math.max(1, ...series.map(({ count }) => count));
    const step = width / Math.max(1, series.length);
    const gap = Math.min(2, step * 0.22);
    return series.map((point, index) => {
        const barHeight = (point.count / max) * (height - 3);
        return {
            ...point,
            x: index * step,
            y: height - barHeight,
            width: step - gap,
            height: barHeight,
        };
    });
}
