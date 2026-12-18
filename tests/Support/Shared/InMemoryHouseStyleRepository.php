<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Shared;

use Yiggle\Hive\Shared\Domain\Brand\HouseStyle;
use Yiggle\Hive\Shared\Domain\Brand\HouseStyleRepositoryInterface;

final class InMemoryHouseStyleRepository implements HouseStyleRepositoryInterface
{
    public function __construct(
        private ?HouseStyle $houseStyle = null,
    ) {
    }

    #[\Override]
    public function find(): ?HouseStyle
    {
        return $this->houseStyle;
    }

    #[\Override]
    public function add(HouseStyle $houseStyle): void
    {
        $this->houseStyle = $houseStyle;
    }
}
