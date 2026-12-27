<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Catalog;

use Symfony\Component\Intl\Currencies;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Connection\ConnectedOffersInterface;
use Yiggle\Hive\Catalog\Application\Search\CatalogNumberInterface;
use Yiggle\Hive\Catalog\Domain\Model\FilterDisplay;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Application\Price\Prices;

/**
 * Visitors filter products by price and sort them on it.
 *
 * @internal
 */
final readonly class PriceNumber implements CatalogNumberInterface
{
    public function __construct(
        private Prices $prices,
        private TranslatorInterface $translator,
        private ConnectedOffersInterface $connected,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'shop_price';
    }

    #[\Override]
    public function label(string $locale): string
    {
        return $this->translator->trans('yiggle_hive.catalog.price_in', [
            '{currency}' => Currencies::getSymbol($this->prices->currency->code, $locale),
        ], 'yiggle_hive', $locale);
    }

    #[\Override]
    public function decimals(): int
    {
        return $this->prices->currency->fractionDigits;
    }

    #[\Override]
    public function display(): FilterDisplay
    {
        return FilterDisplay::Slider;
    }

    #[\Override]
    public function of(string $productId, array $itemIds): array
    {
        $own = array_values(array_map(static fn (Money $price): int => $price->minor, $this->prices->of($productId, $itemIds)));

        return $own === [] ? $this->connected->pricesOf($productId, $this->prices->currency->code) : $own;
    }
}
