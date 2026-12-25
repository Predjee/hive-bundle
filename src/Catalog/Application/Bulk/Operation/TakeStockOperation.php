<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk\Operation;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Yiggle\Hive\Catalog\Application\Bulk\BulkFields;
use Yiggle\Hive\Catalog\Application\Bulk\BulkInput;
use Yiggle\Hive\Catalog\Application\Bulk\BulkOperationInterface;
use Yiggle\Hive\Catalog\Application\Bulk\ProductEditorInterface;

/**
 * Takes units from every counted product or variant; one that would go below zero is refused.
 *
 * @internal
 */
#[AsTaggedItem(priority: 30)]
final readonly class TakeStockOperation implements BulkOperationInterface
{
    private const string UNITS = 'take_stock_units';

    #[\Override]
    public static function key(): string
    {
        return 'take_stock';
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.catalog.bulk.take_stock';
    }

    #[\Override]
    public function fields(BulkFields $fields): void
    {
        $fields->fields()->number(self::UNITS, 'yiggle_hive.catalog.bulk.units')->required();
    }

    #[\Override]
    public function apply(ProductEditorInterface $product, BulkInput $input): void
    {
        $product->adjustStock(-($input->int(self::UNITS) ?? 0));
    }
}
