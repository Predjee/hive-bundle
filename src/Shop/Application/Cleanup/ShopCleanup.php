<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cleanup;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Shop\Application\Customer\KeptForBuyer;
use Yiggle\Hive\Shop\Domain\Repository\CartRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\OfferRepositoryInterface;

/**
 * Removes carts and wish lists nobody used for a while, and the prices and terms of products that are gone for good. A product in the
 * trash keeps them, because it can come back.
 *
 * @internal
 */
final readonly class ShopCleanup
{
    public function __construct(
        private CartRepositoryInterface $carts,
        private OfferRepositoryInterface $offers,
        private ProductDirectoryInterface $products,
        private ClockInterface $clock,
        private KeptForBuyer $kept,
        #[Autowire(param: 'yiggle_hive.shop.cart_days')]
        private int $days,
    ) {
    }

    /**
     * @return array{carts: int, products: int} how many carts were removed, and of how many products the prices
     */
    public function run(): array
    {
        $carts = $this->carts->removeUnusedSince($this->clock->now()->modify(\sprintf('-%d days', $this->days)));
        // The offers are read first, so a product added meanwhile is never taken for a removed one.
        $gone = $this->products->goneForGood($this->offers->productIds());
        $this->offers->removeOf($gone);
        $this->kept->forgetOld();

        return [
            'carts' => $carts,
            'products' => \count($gone),
        ];
    }
}
