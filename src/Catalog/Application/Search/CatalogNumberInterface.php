<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Search;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Catalog\Domain\Model\FilterDisplay;

/**
 * A number another slice or a host keeps with the products, such as a price, that visitors filter and sort on. It is a
 * field of the search index, so build the index again after adding one, and dispatch ProductsChanged when a number
 * changes outside a save of its product. Autoconfigured services are tagged.
 *
 * @api
 */
#[AutoconfigureTag(self::TAG)]
interface CatalogNumberInterface
{
    public const string TAG = 'yiggle_hive.catalog.number';

    /**
     * Its name in queries and page addresses: lowercase letters, digits and underscores. It goes before a property with
     * the same code, so start it with your slice's or project's name.
     */
    public static function key(): string;

    /**
     * What visitors and editors read, with its unit, such as "Price (€)".
     */
    public function label(string $locale): string;

    /**
     * How many of a number's digits are decimals: 2 when 1250 reads as 12.50.
     */
    public function decimals(): int;

    public function display(): FilterDisplay;

    /**
     * The numbers of what can be bought of a product; it is found by any of them and sorted on the lowest.
     *
     * @param list<string> $itemIds the product itself, or its active variants when its type has variants
     *
     * @return list<int>
     */
    public function of(string $productId, array $itemIds): array;
}
