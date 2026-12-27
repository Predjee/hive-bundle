<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Stock;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Names what can still be ordered when nothing is left, such as what is made or bought on order. Autoconfigured services are tagged.
 *
 * @api
 */
#[AutoconfigureTag]
interface KeepsSellingInterface
{
    /**
     * @param array<string, string> $productOf product id by item id
     *
     * @return list<string> the item ids
     */
    public function among(array $productOf): array;
}
