<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Application\Places;

use Yiggle\Hive\Warehouse\Domain\Model\Place;
use Yiggle\Hive\Warehouse\Domain\WarehouseRefused;

/**
 * `A1-01` to `A1-20`: the last number counts on, as long as the first one is written.
 *
 * @internal
 */
final readonly class PlaceSeries
{
    private const int MOST = 500;

    private function __construct()
    {
    }

    /**
     * @return non-empty-list<string>
     *
     * @throws WarehouseRefused
     */
    public static function codes(string $from, string $to): array
    {
        $from = Place::normalized($from);
        $to = Place::normalized($to);
        if ($to === '' || $to === $from) {
            return [$from];
        }
        if (preg_match('/^(.*?)(\d+)(\D*)$/u', $from, $first) !== 1 || preg_match('/^(.*?)(\d+)(\D*)$/u', $to, $last) !== 1 || $first[1] !== $last[1] || $first[3] !== $last[3]) {
            throw WarehouseRefused::noSeries();
        }
        $count = (int) $last[2] - (int) $first[2];
        if ($count < 1 || $count >= self::MOST) {
            throw WarehouseRefused::noSeries();
        }

        return array_map(static fn (int $number): string => $first[1] . str_pad((string) $number, \strlen($first[2]), '0', \STR_PAD_LEFT) . $first[3], range((int) $first[2], (int) $last[2]));
    }
}
