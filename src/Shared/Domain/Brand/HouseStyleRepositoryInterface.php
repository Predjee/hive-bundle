<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Brand;

/**
 * @internal
 */
interface HouseStyleRepositoryInterface
{
    public function find(): ?HouseStyle;

    public function add(HouseStyle $houseStyle): void;
}
