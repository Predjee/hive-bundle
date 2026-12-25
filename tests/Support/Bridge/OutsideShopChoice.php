<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Bridge;

use Yiggle\Hive\Shared\Application\Install\InstallBlock;
use Yiggle\Hive\Shared\Application\Install\InstallChoiceInterface;

/**
 * Puts the other shop among the answers of the installer.
 */
final readonly class OutsideShopChoice implements InstallChoiceInterface
{
    #[\Override]
    public function block(): InstallBlock
    {
        return InstallBlock::Shop;
    }

    #[\Override]
    public function key(): string
    {
        return 'outside';
    }

    #[\Override]
    public function label(): string
    {
        return 'With the outside shop';
    }

    #[\Override]
    public function configuration(): array
    {
        return [
            'catalog' => [
                'count_stock' => false,
            ],
        ];
    }

    #[\Override]
    public function nextSteps(): array
    {
        return ['Set OUTSIDE_SHOP_URL in .env.local'];
    }
}
