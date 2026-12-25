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

    /**
     * PostgreSQL hue calculation. The column is fixed by CatalogKind, never client input.
     *
     * @return literal-string
     */
    public static function expression(CatalogKind $kind): string
    {
        $column = $kind->value.'.color';

        return <<<SQL
            (SELECT CASE
                WHEN hi IS NULL THEN NULL
                WHEN hi <= 32 THEN 'black'
                WHEN lo >= 235 THEN 'white'
                WHEN delta <= 25 OR delta <= hi * 0.12 THEN 'gray'
                WHEN hue >= 15 AND hue < 52 AND hi < 185 THEN 'brown'
                WHEN (hue < 15 OR hue >= 345) AND lo >= 100 AND hi >= 190 THEN 'pink'
                WHEN hue < 15 OR hue >= 345 THEN 'red'
                WHEN hue < 45 THEN 'orange'
                WHEN hue < 70 THEN 'yellow'
                WHEN hue < 165 THEN 'green'
                WHEN hue < 195 THEN 'cyan'
                WHEN hue < 255 THEN 'blue'
                WHEN hue < 295 THEN 'purple'
                ELSE 'pink'
            END
            FROM (SELECT CASE WHEN {$column} ~* '^#[0-9a-f]{6}$' THEN decode(substr({$column}, 2), 'hex') END AS rgb) AS encoded
            CROSS JOIN LATERAL (SELECT get_byte(rgb, 0) AS r, get_byte(rgb, 1) AS g, get_byte(rgb, 2) AS b) AS channels
            CROSS JOIN LATERAL (SELECT greatest(r, g, b) AS hi, least(r, g, b) AS lo) AS extremes
            CROSS JOIN LATERAL (SELECT hi - lo AS delta) AS spread
            CROSS JOIN LATERAL (
                SELECT CASE
                    WHEN hi = r THEN 60.0 * (g - b) / NULLIF(delta, 0) + CASE WHEN g < b THEN 360 ELSE 0 END
                    WHEN hi = g THEN 60.0 * (b - r) / NULLIF(delta, 0) + 120
                    ELSE 60.0 * (r - g) / NULLIF(delta, 0) + 240
                END AS hue
            ) AS coordinates)
            SQL;
    }
}
