<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Wish;

/**
 * The wish lists of the shop.
 *
 * @api
 *
 * @use-only
 */
interface WishListsInterface
{
    /**
     * Shows them, given `wishes`.
     */
    public const string TEMPLATE = '@YiggleHive/shop/_wishes.html.twig';

    /**
     * What somebody who is known keeps, the latest first. What the website no longer shows is left out.
     *
     * @param list<string> $ids as `KnownBuyerInterface` gives them
     *
     * @return list<WishedProduct>
     */
    public function ofBuyer(array $ids, string $locale): array;
}
