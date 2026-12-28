<?php

namespace App\Authorization;

/** Stable application permission keys; scope and guard remain part of each grant. */
final class PermissionNames
{
    public const string BACKUPS_CREATE = 'backups.create';

    public const string BACKUPS_DELETE = 'backups.delete';

    public const string BACKUPS_RESTORE = 'backups.restore';

    public const string BACKUPS_VIEW = 'backups.view';

    public const string BRANDS_CREATE = 'brands.create';

    public const string BRANDS_DELETE = 'brands.delete';

    public const string BRANDS_EDIT = 'brands.edit';

    public const string BRANDS_VIEW = 'brands.view';

    public const string CATEGORIES_CREATE = 'categories.create';

    public const string CATEGORIES_DELETE = 'categories.delete';

    public const string CATEGORIES_EDIT = 'categories.edit';

    public const string CATEGORIES_VIEW = 'categories.view';

    public const string COLLECTIONS_CREATE = 'collections.create';

    public const string COLLECTIONS_DELETE = 'collections.delete';

    public const string COLLECTIONS_EDIT = 'collections.edit';

    public const string COLLECTIONS_VIEW = 'collections.view';

    public const string CONTAINER_TYPES_CREATE = 'container_types.create';

    public const string CONTAINER_TYPES_DELETE = 'container_types.delete';

    public const string CONTAINER_TYPES_EDIT = 'container_types.edit';

    public const string CONTAINER_TYPES_VIEW = 'container_types.view';

    public const string CONTAINERS_CREATE = 'containers.create';

    public const string CONTAINERS_DELETE = 'containers.delete';

    public const string CONTAINERS_EDIT = 'containers.edit';

    public const string CONTAINERS_VIEW = 'containers.view';

    public const string COUNTRIES_CREATE = 'countries.create';

    public const string COUNTRIES_DELETE = 'countries.delete';

    public const string COUNTRIES_EDIT = 'countries.edit';

    public const string COUNTRIES_VIEW = 'countries.view';

    public const string CURRENCIES_CREATE = 'currencies.create';

    public const string CURRENCIES_DELETE = 'currencies.delete';

    public const string CURRENCIES_EDIT = 'currencies.edit';

    public const string CURRENCIES_VIEW = 'currencies.view';

    public const string CUSTOM_ATTRIBUTES_CREATE = 'custom_attributes.create';

    public const string CUSTOM_ATTRIBUTES_DELETE = 'custom_attributes.delete';

    public const string CUSTOM_ATTRIBUTES_EDIT = 'custom_attributes.edit';

    public const string CUSTOM_ATTRIBUTES_VIEW = 'custom_attributes.view';

    public const string EQUIPMENT_TYPES_CREATE = 'equipment_types.create';

    public const string EQUIPMENT_TYPES_DELETE = 'equipment_types.delete';

    public const string EQUIPMENT_TYPES_EDIT = 'equipment_types.edit';

    public const string EQUIPMENT_TYPES_VIEW = 'equipment_types.view';

    public const string EQUIPMENTS_CREATE = 'equipments.create';

    public const string EQUIPMENTS_DELETE = 'equipments.delete';

    public const string EQUIPMENTS_EDIT = 'equipments.edit';

    public const string EQUIPMENTS_LAYOUT_EDIT = 'equipments.layout-edit';

    public const string EQUIPMENTS_VIEW = 'equipments.view';

    public const string FLOORS_CREATE = 'floors.create';

    public const string FLOORS_DELETE = 'floors.delete';

    public const string FLOORS_EDIT = 'floors.edit';

    public const string FLOORS_VIEW = 'floors.view';

    public const string ICONS_CREATE = 'icons.create';

    public const string ICONS_DELETE = 'icons.delete';

    public const string ICONS_EDIT = 'icons.edit';

    public const string ICONS_VIEW = 'icons.view';

    public const string ITEM_TYPES_CREATE = 'item_types.create';

    public const string ITEM_TYPES_DELETE = 'item_types.delete';

    public const string ITEM_TYPES_EDIT = 'item_types.edit';

    public const string ITEM_TYPES_VIEW = 'item_types.view';

    public const string ITEMS_CREATE = 'items.create';

    public const string ITEMS_DELETE = 'items.delete';

    public const string ITEMS_EDIT = 'items.edit';

    public const string ITEMS_VIEW = 'items.view';

    public const string LOCATIONS_CREATE = 'locations.create';

    public const string LOCATIONS_DELETE = 'locations.delete';

    public const string LOCATIONS_EDIT = 'locations.edit';

    public const string LOCATIONS_VIEW = 'locations.view';

    public const string ORGANIZATIONS_CREATE = 'organizations.create';

    public const string ORGANIZATIONS_DELETE = 'organizations.delete';

    public const string ORGANIZATIONS_EDIT = 'organizations.edit';

    public const string ORGANIZATIONS_VIEW = 'organizations.view';

    public const string PERMISSIONS_CREATE = 'permissions.create';

    public const string PERMISSIONS_DELETE = 'permissions.delete';

    public const string PERMISSIONS_EDIT = 'permissions.edit';

    public const string PERMISSIONS_VIEW = 'permissions.view';

    public const string PERSONS_CREATE = 'persons.create';

    public const string PERSONS_EDIT = 'persons.edit';

    public const string PERSONS_VIEW = 'persons.view';

    public const string PRINT_TEMPLATES_CREATE = 'print_templates.create';

    public const string PRINT_TEMPLATES_DELETE = 'print_templates.delete';

    public const string PRINT_TEMPLATES_EDIT = 'print_templates.edit';

    public const string PRINT_TEMPLATES_VIEW = 'print_templates.view';

    public const string ROLES_CREATE = 'roles.create';

    public const string ROLES_DELETE = 'roles.delete';

    public const string ROLES_EDIT = 'roles.edit';

    public const string ROLES_VIEW = 'roles.view';

    public const string ROOMS_CREATE = 'rooms.create';

    public const string ROOMS_DELETE = 'rooms.delete';

    public const string ROOMS_EDIT = 'rooms.edit';

    public const string ROOMS_VIEW = 'rooms.view';

    public const string SERIAL_NUMBERS_CREATE = 'serial_numbers.create';

    public const string SERIAL_NUMBERS_DELETE = 'serial_numbers.delete';

    public const string SERIAL_NUMBERS_EDIT = 'serial_numbers.edit';

    public const string SERIAL_NUMBERS_VIEW = 'serial_numbers.view';

    public const string SETTINGS_EDIT = 'settings.edit';

    public const string SETTINGS_VIEW = 'settings.view';

    public const string SHELFS_CREATE = 'shelfs.create';

    public const string SHELFS_DELETE = 'shelfs.delete';

    public const string SHELFS_EDIT = 'shelfs.edit';

    public const string SHELFS_VIEW = 'shelfs.view';

    public const string SYSTEM_INFO_VIEW = 'system_info.view';

    public const string TAGS_CREATE = 'tags.create';

    public const string TAGS_DELETE = 'tags.delete';

    public const string TAGS_EDIT = 'tags.edit';

    public const string TAGS_VIEW = 'tags.view';

    public const string UNIT_OF_MEASUREMENT_TYPES_CREATE = 'unit_of_measurement_types.create';

    public const string UNIT_OF_MEASUREMENT_TYPES_DELETE = 'unit_of_measurement_types.delete';

    public const string UNIT_OF_MEASUREMENT_TYPES_EDIT = 'unit_of_measurement_types.edit';

    public const string UNIT_OF_MEASUREMENT_TYPES_VIEW = 'unit_of_measurement_types.view';

    public const string UNITS_OF_MEASUREMENT_CREATE = 'units_of_measurement.create';

    public const string UNITS_OF_MEASUREMENT_DELETE = 'units_of_measurement.delete';

    public const string UNITS_OF_MEASUREMENT_EDIT = 'units_of_measurement.edit';

    public const string UNITS_OF_MEASUREMENT_VIEW = 'units_of_measurement.view';

    public const string USERS_CREATE = 'users.create';

    public const string USERS_DELETE = 'users.delete';

    public const string USERS_EDIT = 'users.edit';

    public const string USERS_VIEW = 'users.view';

    public const string VEHICLES_CREATE = 'vehicles.create';

    public const string VEHICLES_EDIT = 'vehicles.edit';

    public const string VEHICLES_VIEW = 'vehicles.view';
}
