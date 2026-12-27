<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk\Operation;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Yiggle\Hive\Catalog\Application\Bulk\BulkFields;
use Yiggle\Hive\Catalog\Application\Bulk\BulkInput;
use Yiggle\Hive\Catalog\Application\Bulk\BulkOperationInterface;
use Yiggle\Hive\Catalog\Application\Bulk\ProductEditorInterface;

/**
 * Adds units to every counted product or variant, as for a delivery.
 *
 * @internal
 */
#[AsTaggedItem(priority: 40)]
final readonly class AddStockOperation implements BulkOperationInterface
{
    private const string UNITS = 'add_stock_units';

    #[\Override]
    public static function key(): string
    {
        return 'add_stock';
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.catalog.bulk.add_stock';
    }

    #[\Override]
    public function fields(BulkFields $fields): void
    {
        $fields->fields()->number(self::UNITS, 'yiggle_hive.catalog.bulk.units')->required();
    }

    #[\Override]
    public function apply(ProductEditorInterface $product, BulkInput $input): void
    {
        $product->adjustStock($input->int(self::UNITS) ?? 0);
    }
}
