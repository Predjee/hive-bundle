<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cleanup;

use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\OfferRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\ReviewRepositoryInterface;

/**
 * What the shop keeps beside products that are gone for good.
 *
 * @internal
 */
final readonly class RemovedProducts
{
    public function __construct(
        private OfferRepositoryInterface $offers,
        private ReviewRepositoryInterface $reviews,
        private ProductDirectoryInterface $products,
    ) {
    }

    /**
     * @return int of how many products the prices were removed
     */
    public function forget(): int
    {
        // What is kept is read first, so a product added meanwhile is never taken for a removed one.
        $gone = $this->products->goneForGood($this->offers->productIds());
        $this->offers->removeOf($gone);
        $this->reviews->removeOf($this->products->goneForGood($this->reviews->productIds()));

        return \count($gone);
    }
}
