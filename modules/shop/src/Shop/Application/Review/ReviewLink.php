<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Review;

use Yiggle\Hive\Shop\Application\Website\SignedPathsInterface;

/**
 * Where a customer writes what they think of the products of one order.
 *
 * @internal
 */
final readonly class ReviewLink
{
    public const string ROUTE = 'hive_shop_review';

    private const int DAYS = 90;

    public function __construct(
        private SignedPathsInterface $paths,
    ) {
    }

    /**
     * Without scheme and host.
     */
    public function path(string $submissionUuid, string $locale): string
    {
        return $this->paths->path(self::ROUTE, [
            '_locale' => $locale,
            'id' => $submissionUuid,
        ], self::DAYS);
    }

    /**
     * @param string $address path and query, as it was asked for
     */
    public function isOurs(string $address): bool
    {
        return $this->paths->isOurs($address);
    }
}
