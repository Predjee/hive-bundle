<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Review;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Domain\Model\Review;
use Yiggle\Hive\Shop\Domain\Model\ReviewAuthor;
use Yiggle\Hive\Shop\Domain\Repository\ReviewRepositoryInterface;

/**
 * Only who bought a product here writes about it. The shop reads a review before it is shown.
 *
 * @internal
 */
final readonly class Reviews
{
    public function __construct(
        private ReviewRepositoryInterface $reviews,
        private ReviewableOrders $orders,
        private ProductViewsInterface $products,
        private Reviewer $reviewer,
        private ClockInterface $clock,
        #[Autowire(param: 'yiggle_hive.shop.reviews')]
        private bool $isOffered = true,
    ) {
    }

    /**
     * @return list<ReviewableProduct>
     */
    public function of(OrderInterface $order, string $locale): array
    {
        $productIds = $this->isOffered ? $this->orders->productsOf($order) : [];
        $written = $productIds === [] ? [] : $this->reviews->ofOrder($order->getSubmission()->getUuid());
        $products = $productIds === [] ? [] : $this->products->ofProducts($productIds, $locale);

        return array_map(static fn (string $id): ReviewableProduct => new ReviewableProduct($products[$id], $written[$id] ?? null), array_keys($products));
    }

    /**
     * Whether there is something left to write about.
     */
    public function canWrite(OrderInterface $order): bool
    {
        return $this->isOffered && array_diff($this->orders->productsOf($order), array_map(strval(...), array_keys($this->reviews->ofOrder($order->getSubmission()->getUuid())))) !== [];
    }

    /**
     * @return bool false when they did not order it, or gave no stars
     */
    public function write(OrderInterface $order, WrittenReview $written, string $locale): bool
    {
        if (! $this->isOffered || $written->stars < 1 || $written->stars > Review::MOST_STARS || ! \in_array($written->productId, $this->orders->productsOf($order), true)) {
            return false;
        }
        $submission = $order->getSubmission();
        $this->reviews->add(new Review($written->productId, $submission->getUuid(), $written->stars, $written->text, new ReviewAuthor($written->name, $this->reviewer->email($submission), $locale), $this->clock->now()));

        return true;
    }
}
