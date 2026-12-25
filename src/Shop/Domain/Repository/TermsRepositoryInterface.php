<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Repository;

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

    public function add(Terms $terms): void;
}
