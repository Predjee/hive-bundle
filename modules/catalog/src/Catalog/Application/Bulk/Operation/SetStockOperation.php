<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk\Operation;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Yiggle\Hive\Catalog\Application\Bulk\BulkFields;
use Yiggle\Hive\Catalog\Application\Bulk\BulkInput;
use Yiggle\Hive\Catalog\Application\Bulk\BulkOperationInterface;
use Yiggle\Hive\Catalog\Application\Bulk\ProductEditorInterface;

/**
 * Counts the products, or every variant of them, at the number given; empty stops counting.
 *
 * @internal
 */
#[AsTaggedItem(priority: 50)]
final readonly class SetStockOperation implements BulkOperationInterface
{
    private const string UNITS = 'set_stock_units';

    #[\Override]
    public static function key(): string
    {
        return 'set_stock';
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.catalog.bulk.set_stock';
    }

    #[\Override]
    public function fields(BulkFields $fields): void
    {
        $fields->fields()->number(self::UNITS, 'yiggle_hive.catalog.bulk.units')->help('yiggle_hive.catalog.bulk.set_stock_info');
    }

    #[\Override]
    public function apply(ProductEditorInterface $product, BulkInput $input): void
    {
        $product->setStock($input->int(self::UNITS));
    }
}
