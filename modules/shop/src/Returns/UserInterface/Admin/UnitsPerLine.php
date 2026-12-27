<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\UserInterface\Admin;

use Symfony\Component\HttpFoundation\InputBag;
use Yiggle\Hive\Shared\Domain\WholeNumber;

/**
 * Numbers an editor typed beside the goods.
 *
 * @internal
 */
final class UnitsPerLine
{
    private function __construct()
    {
    }

    /**
     * @param InputBag<string> $data
     *
     * @return array<int, int> by the id of the order line
     */
    public static function in(InputBag $data, string $name): array
    {
        $units = [];
        foreach ($data->has($name) ? $data->all($name) : [] as $line => $number) {
            $units[(int) $line] = WholeNumber::of($number) ?? 0;
        }

        return $units;
    }
}
