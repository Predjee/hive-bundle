<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Repository;

use Yiggle\Hive\Shop\Domain\Model\Review;
use Yiggle\Hive\Shop\Domain\Rating;

/**
 * @internal
 */
interface ReviewRepositoryInterface
{
    /**
     * Once per product and order; a second one is ignored.
     */
    public function add(Review $review): void;

    public function get(string $id): ?Review;

    /**
     * The caller flushes.
     */
    public function remove(Review $review): void;

    /**
     * @return array<string, Review> by product id
     */
    public function ofOrder(string $submissionUuid): array;

    /**
     * @return list<Review> the latest first
     */
    public function shownOf(string $productId, int $limit): array;

    /**
     * @param list<string> $productIds
     *
     * @return array<string, Rating> by product id; a product without shown reviews is left out
     */
    public function ratings(array $productIds): array;

    /**
     * @return list<Review> those nobody read first, then the latest
     */
    public function latest(int $limit): array;

    /**
     * @param list<string> $emails
     *
     * @return list<Review>
     */
    public function ofAddresses(array $emails): array;

    /**
     * @param list<string> $productIds
     */
    public function removeOf(array $productIds): void;

    /**
     * @return list<string> the products with a review
     */
    public function productIds(): array;

    public function flush(): void;
}
