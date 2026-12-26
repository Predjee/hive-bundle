<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Stock;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Whether stock plays a part here: nothing is in stock where nothing is sold.
 *
 * @internal
 */
final readonly class StockUse
{
    /**
     * @param bool $entered editors fill it in
     * @param bool $shown   it is known, whoever counts it
     */
    public function __construct(
        #[Autowire(param: 'yiggle_hive.catalog.count_stock')]
        public bool $entered = true,
        #[Autowire(param: 'yiggle_hive.catalog.show_stock')]
        public bool $shown = true,
    ) {
    }
}
