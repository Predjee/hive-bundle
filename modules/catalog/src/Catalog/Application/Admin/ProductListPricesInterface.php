<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * What the products cost, for the list an administrator works with. The first that knows a price gives it. Autoconfigured services
 * are tagged.
 *
 * @api
 */
#[AutoconfigureTag]
interface ProductListPricesInterface
{
    /**
     * Written out in the language of the administrator, such as "From 9.50" with the sign of the currency.
     *
     * @param list<string> $productIds
     *
     * @return array<string, string> by product id; one without a price is left out
     */
    public function prices(array $productIds, string $locale, string $adminLocale): array;
}
