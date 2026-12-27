<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk\Operation;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Yiggle\Hive\Catalog\Application\Bulk\BulkFields;
use Yiggle\Hive\Catalog\Application\Bulk\BulkInput;
use Yiggle\Hive\Catalog\Application\Bulk\BulkOperationInterface;
use Yiggle\Hive\Catalog\Application\Bulk\BulkRefusal;
use Yiggle\Hive\Catalog\Application\Bulk\ProductEditorInterface;

/**
 * @internal
 */
#[AsTaggedItem(priority: 60)]
final readonly class ClearValueOperation implements BulkOperationInterface
{
    private const string PROPERTY = 'clear_value_property';

    #[\Override]
    public static function key(): string
    {
        return 'clear_value';
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.catalog.bulk.clear_value';
    }

    #[\Override]
    public function fields(BulkFields $fields): void
    {
        $fields->property(self::PROPERTY, 'yiggle_hive.catalog.bulk.property')->required();
    }

    #[\Override]
    public function apply(ProductEditorInterface $product, BulkInput $input): void
    {
        $product->clearValue($input->string(self::PROPERTY) ?? throw BulkRefusal::because('yiggle_hive.catalog.bulk.error.no_property'));
    }
}
