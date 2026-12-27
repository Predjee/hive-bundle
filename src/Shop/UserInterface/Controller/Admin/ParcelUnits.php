<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Admin;

use Symfony\Component\HttpFoundation\InputBag;
use Yiggle\Hive\Shared\Domain\WholeNumber;

/**
 * What an editor puts in a parcel: `units`, by the id of the order line.
 *
 * @internal
 */
final class ParcelUnits
{
    private function __construct()
    {
    }

    /**
     * @param InputBag<string> $data
     *
     * @return array<int, int>|null null for everything that is left
     */
    public static function in(InputBag $data): ?array
    {
        if (! $data->has('units')) {
            return null;
        }
        $units = [];
        foreach ($data->all('units') as $lineId => $number) {
            $units[(int) $lineId] = WholeNumber::of($number) ?? 0;
        }

        return $units;
    }
}
