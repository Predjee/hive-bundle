<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Customer;

use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Application\Cart\SellableItem;
use Yiggle\Hive\Shop\Application\Cart\SellableItems;
use Yiggle\Hive\Shop\Application\Review\ReviewLink;
use Yiggle\Hive\Shop\Application\Review\Reviews;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;
use Yiggle\Hive\Shop\Application\Withdrawal\WithdrawalLink;
use Yiggle\Hive\Submission\Domain\Model\ItemReference;

/**
 * @internal
 */
final readonly class OrderAftercare implements OrderAftercareInterface
{
    public const string AGAIN = 'hive_shop_cart_again';

    public function __construct(
        private ProductDirectoryInterface $products,
        private SellableItems $items,
        private WithdrawalLink $withdrawal,
        private UrlGeneratorInterface $urls,
        private Reviews $reviews,
        private ReviewLink $review,
    ) {
    }

    #[\Override]
    public function orderAgain(OrderInterface $order, string $locale): ?OrderAgain
    {
        $units = self::unitsOf($order);
        $products = array_filter(array_combine(array_keys($units), array_map(fn (int|string $itemId): ?string => $this->products->productIdOf((string) $itemId), array_keys($units))));
        $forSale = array_filter($products === [] ? [] : $this->items->all($products, $locale), static fn (SellableItem $item): bool => ! $item->isSoldOut());
        if ($forSale === []) {
            return null;
        }
        try {
            return new OrderAgain($this->urls->generate(self::AGAIN, [
                '_locale' => $locale,
            ]), array_intersect_key($units, $forSale));
        } catch (RouteNotFoundException) {
            return null;
        }
    }

    #[\Override]
    public function withdrawalUrl(OrderInterface $order, string $locale): ?string
    {
        return $this->withdrawal->of($order->getSubmission(), $locale);
    }

    #[\Override]
    public function reviewUrl(OrderInterface $order, string $locale): ?string
    {
        return $this->reviews->canWrite($order) ? $this->review->path($order->getSubmission()->getUuid(), $locale) : null;
    }

    /**
     * @return array<string, int> by item id, of what the shop sells
     */
    private static function unitsOf(OrderInterface $order): array
    {
        $units = [];
        foreach ($order->getLines() as $line) {
            $itemId = $line->getItemReference() === null ? null : ShopAvailability::itemId(new ItemReference($line->getItemReference()));
            if ($itemId !== null) {
                $units[$itemId] = ($units[$itemId] ?? 0) + $line->getQuantity();
            }
        }

        return $units;
    }
}
