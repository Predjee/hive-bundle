<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Feed;

/**
 * Keeps the catalogue's stock equal to that of a system that counts it. The catalogue has its own copy, so no page and no
 * order waits for the other system.
 *
 * @api
 *
 * @use-only
 */
interface StockFeedInterface
{
    /**
     * What `ItemFeedsInterface` calls the count of an item.
     */
    public const string FIELD = 'stock';

    /**
     * @param string               $source    the system's name as editors know it, the same as for its orders
     * @param iterable<string, int> $units    on hand by article number; below zero counts as zero
     * @param \DateTimeImmutable   $countedAt when the system gave these numbers: what is sold here and was not known there
     *                                        at that moment is taken off
     */
    public function recount(string $source, iterable $units, \DateTimeImmutable $countedAt): FeedReport;

    /**
     * Gives the stock back to the editors, for when the system goes. The numbers stay.
     *
     * @return int how many items
     */
    public function release(string $source): int;
}
