<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Repository;

use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shop\Domain\Model\Terms;

/**
 * @internal
 */
interface TermsRepositoryInterface
{
    /**
     * @return array<string, Terms> by item, with those added in this request
     */
    public function ofProduct(string $productId): array;

    /**
     * @param list<string> $productIds
     *
     * @return array<string, Terms> by item, with those added in this request
     */
    public function ofProducts(array $productIds): array;

    /**
     * @return list<TaxCategory> chosen for any product or variant
     */
    public function taxCategories(): array;

    /**
     * Whether anything is sold without having it.
     */
    public function sellsLater(): bool;

    public function add(Terms $terms): void;
}
