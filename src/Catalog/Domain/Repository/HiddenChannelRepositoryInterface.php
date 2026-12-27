<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Repository;

/**
 * @internal
 */
interface HiddenChannelRepositoryInterface
{
    /**
     * @return list<string> the channels a product is not shown on
     */
    public function ofProduct(string $productId): array;

    /**
     * @return list<string> the products that are not shown on a channel
     */
    public function productsHiddenOn(string $channel): array;

    /**
     * @param list<string> $channels
     */
    public function hide(string $productId, array $channels): void;
}
