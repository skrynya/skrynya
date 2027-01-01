<?php

namespace App\Services\Catalog;

/** Coarse, bounded color families for catalog filtering; exact entity colors remain unchanged. */
enum CatalogColorFamily: string
{
    case Red = 'red';
    case Orange = 'orange';
    case Yellow = 'yellow';
    case Green = 'green';
    case Cyan = 'cyan';
    case Blue = 'blue';
    case Purple = 'purple';
    case Pink = 'pink';
    case Brown = 'brown';
    case White = 'white';
    case Gray = 'gray';
    case Black = 'black';

    public function swatch(): string
    {
        return match ($this) {
            self::Red => '#dc2626',
            self::Orange => '#f97316',
            self::Yellow => '#eab308',
            self::Green => '#16a34a',
            self::Cyan => '#06b6d4',
            self::Blue => '#2563eb',
            self::Purple => '#9333ea',
            self::Pink => '#db2777',
            self::Brown => '#92400e',
            self::White => '#ffffff',
            self::Gray => '#737373',
            self::Black => '#111111',
        };
    }
}
