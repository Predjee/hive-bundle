<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

/**
 * A part of a product that visitors search, filter or sort on: a change to it is a change to the product in the search.
 *
 * @internal
 */
interface SearchedPartInterface
{
    public function getProduct(): Product;
}
