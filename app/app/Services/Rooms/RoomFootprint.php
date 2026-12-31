<?php

namespace App\Services\Rooms;

use App\Models\Room\Room;
use Illuminate\Validation\ValidationException;

/** Vertex coordinates are basis points of the measured width and depth. */
final class RoomFootprint
{
    private const KEY = 'layout_footprint';

    /** @return list<array{x:int,z:int}>|null */
    public static function read(Room $room): ?array
    {
        $points = $room->getExtraKey(self::KEY);

        return is_array($points) && self::valid($points) ? $points : null;
    }

    public static function revision(Room $room): string
    {
        return hash('sha256', json_encode(self::read($room), JSON_THROW_ON_ERROR));
    }

    /** @param list<array{x:int,z:int}>|null $points */
    public static function save(Room $room, ?array $points): void
    {
        if ($points !== null && ! self::valid($points)) {
            throw ValidationException::withMessages(['footprint' => __('room.layout_invalid_shape')]);
        }
        $room->setExtraKey(self::KEY, $points);
        $room->save();
    }

    /**
     * @param  array<mixed>  $points
     *
     * @phpstan-assert-if-true =list<array{x:int,z:int}> $points
     */
    public static function valid(array $points): bool
    {
        $count = count($points);
        if (! array_is_list($points) || $count < 3 || $count > 32) {
            return false;
        }
        $seen = [];
        foreach ($points as $point) {
            if (! is_array($point) || ! is_int($point['x'] ?? null) || ! is_int($point['z'] ?? null)
                || $point['x'] < 0 || $point['x'] > 10000 || $point['z'] < 0 || $point['z'] > 10000) {
                return false;
            }
            $key = $point['x'].':'.$point['z'];
            if (isset($seen[$key])) {
                return false;
            }
            $seen[$key] = true;
        }
        $area = 0;
        for ($i = 0; $i < $count; $i++) {
            $a = $points[$i];
            $b = $points[($i + 1) % $count];
            $area += $a['x'] * $b['z'] - $b['x'] * $a['z'];
            $c = $points[($i + 2) % $count];
            if (self::cross($a, $b, $c) === 0
                && ($a['x'] - $b['x']) * ($c['x'] - $b['x']) + ($a['z'] - $b['z']) * ($c['z'] - $b['z']) > 0) {
                return false;
            }
            for ($j = $i + 2; $j < $count; $j++) {
                if ($i === 0 && $j === $count - 1) {
                    continue;
                }
                if (self::intersects($a, $b, $points[$j], $points[($j + 1) % $count])) {
                    return false;
                }
            }
        }

        return $area !== 0;
    }

    /**
     * @param  array{x:int,z:int}  $a
     * @param  array{x:int,z:int}  $b
     * @param  array{x:int,z:int}  $c
     */
    private static function cross(array $a, array $b, array $c): int
    {
        return ($b['x'] - $a['x']) * ($c['z'] - $a['z']) - ($b['z'] - $a['z']) * ($c['x'] - $a['x']);
    }

    /**
     * @param  array{x:int,z:int}  $a
     * @param  array{x:int,z:int}  $b
     * @param  array{x:int,z:int}  $p
     */
    private static function between(array $a, array $b, array $p): bool
    {
        return $p['x'] >= min($a['x'], $b['x']) && $p['x'] <= max($a['x'], $b['x'])
            && $p['z'] >= min($a['z'], $b['z']) && $p['z'] <= max($a['z'], $b['z']);
    }

    /**
     * @param  array{x:int,z:int}  $a
     * @param  array{x:int,z:int}  $b
     * @param  array{x:int,z:int}  $c
     * @param  array{x:int,z:int}  $d
     */
    private static function intersects(array $a, array $b, array $c, array $d): bool
    {
        $abC = self::cross($a, $b, $c);
        $abD = self::cross($a, $b, $d);
        $cdA = self::cross($c, $d, $a);
        $cdB = self::cross($c, $d, $b);

        return ($abC === 0 && self::between($a, $b, $c))
            || ($abD === 0 && self::between($a, $b, $d))
            || ($cdA === 0 && self::between($c, $d, $a))
            || ($cdB === 0 && self::between($c, $d, $b))
            || ($abC * $abD < 0 && $cdA * $cdB < 0);
    }
}
