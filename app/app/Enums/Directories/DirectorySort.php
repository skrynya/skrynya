<?php

namespace App\Enums\Directories;

enum DirectorySort: string
{
    case NameAsc = 'name-asc';
    case NameDesc = 'name-desc';
    case Newest = 'newest';
    case Oldest = 'oldest';
    case NumberAsc = 'number-asc';
    case NumberDesc = 'number-desc';
    case CodeAsc = 'code-asc';
    case CodeDesc = 'code-desc';
    case QuantityAsc = 'quantity-asc';
    case QuantityDesc = 'quantity-desc';
    case CustomOrder = 'order';
    case FloorsCount = 'floors-count';
    case RoomsCount = 'rooms-count';
    case EquipmentsCount = 'equipments-count';
    case ContainersCount = 'containers-count';
    case ItemsCount = 'items-count';

    /** @var list<self> */
    public const array NAME_DATE = [self::NameAsc, self::NameDesc, self::Newest, self::Oldest];

    /** @var list<self> */
    public const array DATE_NAME = [self::Newest, self::Oldest, self::NameAsc, self::NameDesc];

    /** @var list<self> */
    public const array NUMBER_DATE = [self::NumberAsc, self::NumberDesc, self::Newest, self::Oldest];

    /** @return 'asc'|'desc' */
    public function direction(): string
    {
        return match ($this) {
            self::NameDesc, self::Newest, self::NumberDesc, self::CodeDesc, self::QuantityDesc,
            self::FloorsCount, self::RoomsCount, self::EquipmentsCount, self::ContainersCount, self::ItemsCount => 'desc',
            default => 'asc',
        };
    }

    public function isDate(): bool
    {
        return $this === self::Newest || $this === self::Oldest;
    }

    public function countRelation(): ?string
    {
        return match ($this) {
            self::FloorsCount => 'floors',
            self::RoomsCount => 'rooms',
            self::EquipmentsCount => 'equipments',
            self::ContainersCount => 'containers',
            self::ItemsCount => 'items',
            default => null,
        };
    }

    /**
     * @param  list<self>  $sorts
     * @return list<string>
     */
    public static function values(array $sorts): array
    {
        return array_map(fn (self $sort) => $sort->value, $sorts);
    }
}
