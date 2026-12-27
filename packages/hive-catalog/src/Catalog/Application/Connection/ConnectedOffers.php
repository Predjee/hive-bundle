<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Connection;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Contracts\Service\ResetInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;

/**
 * Asks the bundle's own shop first, then the connected ones in their order. A shop that does not answer is passed over, so
 * the page shows without its offers.
 *
 * @internal
 */
final class ConnectedOffers implements ConnectedOffersInterface, ResetInterface
{
    /**
     * What was answered in this request: a page asks for its price, its button and its search engine data.
     *
     * @var array<string, array<string, ConnectedOffer>> by product id and language
     */
    private array $answered = [];

    /**
     * @param iterable<ConnectedShopInterface> $shops
     */
    public function __construct(
        private readonly SoldHereInterface $own,
        private readonly ProductViewsInterface $products,
        #[Autowire(param: 'kernel.default_locale')]
        private readonly string $locale,
        #[AutowireIterator(ConnectedShopInterface::class)]
        private readonly iterable $shops = [],
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    #[\Override]
    public function of(array $products): array
    {
        $key = static fn (ProductView $product): string => $product->id() . '@' . $product->locale;
        $new = array_values(array_filter($products, fn (ProductView $product): bool => ! isset($this->answered[$key($product)])));
        $found = $new === [] ? [] : $this->look($new);
        foreach ($new as $product) {
            $this->answered[$key($product)] = $found[$product->id()] ?? [];
        }
        $offers = [];
        foreach ($products as $product) {
            $offers[$product->id()] = $this->answered[$key($product)];
        }

        return array_filter($offers, static fn (array $items): bool => $items !== []);
    }

    #[\Override]
    public function reset(): void
    {
        $this->answered = [];
    }

    #[\Override]
    public function pricesOf(string $productId, string $currency): array
    {
        $offers = $this->look(array_values($this->products->ofProducts([$productId], $this->locale)))[$productId] ?? [];

        return array_values(array_map(static fn (ConnectedOffer $offer): int => $offer->price->minor, array_filter($offers, static fn (ConnectedOffer $offer): bool => $offer->price->currency === $currency)));
    }

    /**
     * @param list<ProductView> $products
     *
     * @return array<string, non-empty-array<string, ConnectedOffer>>
     */
    private function look(array $products): array
    {
        $offers = [];
        $open = null;
        foreach ($this->shops as $shop) {
            $open ??= $this->soldElsewhere($products);
            if ($open === []) {
                break;
            }
            $found = self::perProduct($open, $this->ask($shop, $open));
            $offers += $found;
            $open = array_values(array_filter($open, static fn (ProductView $product): bool => ! isset($found[$product->id()])));
        }

        return $offers;
    }

    /**
     * @param list<ProductView> $products
     *
     * @return list<ProductView>
     */
    private function soldElsewhere(array $products): array
    {
        $own = $this->own->among(array_map(static fn (ProductView $product): string => $product->id(), $products));

        return array_values(array_filter($products, static fn (ProductView $product): bool => ! \in_array($product->id(), $own, true)));
    }

    /**
     * @param list<ProductView> $products
     *
     * @return array<string, ConnectedOffer>
     */
    private function ask(ConnectedShopInterface $shop, array $products): array
    {
        try {
            return $shop->offers($products);
        } catch (\Throwable $failure) {
            $this->logger?->error('A connected shop gave no offers.', [
                'shop' => $shop::class,
                'exception' => $failure,
            ]);

            return [];
        }
    }

    /**
     * @param list<ProductView>             $products
     * @param array<string, ConnectedOffer> $offers by item id
     *
     * @return array<string, non-empty-array<string, ConnectedOffer>>
     */
    private static function perProduct(array $products, array $offers): array
    {
        $found = [];
        foreach ($products as $product) {
            $own = array_intersect_key($offers, array_flip(array_map(static fn (ProductView $item): string => $item->itemId(), $product->items())));
            if ($own !== []) {
                $found[$product->id()] = $own;
            }
        }

        return $found;
    }
}
