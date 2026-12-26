<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Connection;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Intl\Currencies;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Search\CatalogNumberInterface;
use Yiggle\Hive\Catalog\Domain\Model\FilterDisplay;
use Yiggle\Hive\Shared\Domain\Money\Currency;

/**
 * Visitors filter and sort on the prices of connected shops. With the bundle's own shop selling, its price filter takes them
 * in; the key is the same, so an address with a price in it keeps working.
 *
 * @internal
 */
final readonly class ConnectedPrice implements CatalogNumberInterface
{
    public function __construct(
        private ConnectedOffersInterface $offers,
        private TranslatorInterface $translator,
        #[Autowire(param: 'yiggle_hive.catalog.currency')]
        private string $currency,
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
            '{currency}' => Currencies::getSymbol($this->currency, $locale),
        ], 'yiggle_hive', $locale);
    }

    #[\Override]
    public function decimals(): int
    {
        return Currency::of($this->currency)->fractionDigits;
    }

    #[\Override]
    public function display(): FilterDisplay
    {
        return FilterDisplay::Slider;
    }

    #[\Override]
    public function of(string $productId, array $itemIds): array
    {
        return $this->offers->pricesOf($productId, $this->currency);
    }
}
