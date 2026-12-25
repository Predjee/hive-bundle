<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Catalog;

use Yiggle\Hive\Catalog\Application\Search\CatalogNumberInterface;
use Yiggle\Hive\Catalog\Domain\Model\FilterDisplay;

/**
 * A slice that is not the shop: how far a product travelled, in tenths of a kilometre.
 */
final class TestCatalogNumber implements CatalogNumberInterface
{
    /**
     * @var array<string, int> by item id
     */
    public static array $distances = [];

    #[\Override]
    public static function key(): string
    {
        return 'test_distance';
    }

    #[\Override]
    public function label(string $locale): string
    {
        return $locale === 'nl' ? 'Afstand (km)' : 'Distance (km)';
    }

    #[\Override]
    public function decimals(): int
    {
        return 1;
    }

    #[\Override]
    public function display(): FilterDisplay
    {
        return FilterDisplay::Slider;
    }

    #[\Override]
    public function of(string $productId, array $itemIds): array
    {
        return array_values(array_intersect_key(self::$distances, array_flip($itemIds)));
    }
}
