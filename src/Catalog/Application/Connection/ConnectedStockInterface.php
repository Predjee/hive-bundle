<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Connection;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Catalog\Domain\Model\NotEnoughStock;

/**
 * Another system that counts stock, such as an ERP or a till. The catalogue's own count always comes first: only items it
 * does not count are asked here, by article number. Several can be connected; the first that knows an item keeps it, in
 * the order of the services' priority. Autoconfigured services are tagged.
 *
 * @api
 */
#[AutoconfigureTag(self::TAG)]
interface ConnectedStockInterface
{
    public const string TAG = 'yiggle_hive.connected_stock';

    /**
     * @param list<string> $skus article numbers
     *
     * @return array<string, int> units by article number; one this system does not count is left out
     */
    public function countsOf(array $skus): array;

    /**
     * Takes units the bundle's shop sold.
     *
     * @throws NotEnoughStock
     */
    public function take(string $sku, int $quantity): void;

    public function putBack(string $sku, int $quantity): void;
}
