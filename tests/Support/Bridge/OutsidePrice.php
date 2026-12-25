<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Bridge;

use Yiggle\Hive\Catalog\Application\Search\CatalogNumberInterface;
use Yiggle\Hive\Catalog\Application\View\ProductViewProviderInterface;
use Yiggle\Hive\Catalog\Domain\Model\FilterDisplay;

/**
 * Lets visitors filter and sort on the other shop's price.
 */
final readonly class OutsidePrice implements CatalogNumberInterface
{
    public function __construct(
        private OutsideShopApi $api,
        private ProductViewProviderInterface $products,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'outside_price';
    }

    #[\Override]
    public function label(string $locale): string
    {
        return $locale === 'nl' ? 'Prijs (€)' : 'Price (€)';
    }

    #[\Override]
    public function decimals(): int
    {
        return 2;
    }

    #[\Override]
    public function display(): FilterDisplay
    {
        return FilterDisplay::Slider;
    }

    #[\Override]
    public function of(string $productId, array $itemIds): array
    {
        $product = $this->products->product($productId, 'en');

        return $product === null ? [] : $this->api->cents($product);
    }
}
