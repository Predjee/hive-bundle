<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Order;

/**
 * What customers buy in the same order. Point the service at your own to let something else recommend, such as a search engine.
 *
 * @api
 */
interface BoughtTogetherInterface
{
    /**
     * @param list<string> $productIds
     *
     * @return list<string> ids of other products, what goes with these most often first
     */
    public function with(array $productIds, int $limit): array;
}
