<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

/**
 * @api
 */
enum ProductCollectionKind: string
{
    case Category = 'category';

    case Type = 'type';
}
