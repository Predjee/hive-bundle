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
 * Gives one property the same value on every product, with the field the product form has for that property.
 *
 * @internal
 */
#[AsTaggedItem(priority: 70)]
final readonly class SetValueOperation implements BulkOperationInterface
{
    private const string PROPERTY = 'set_value_property';

    #[\Override]
    public static function key(): string
    {
        return 'set_value';
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.catalog.bulk.set_value';
    }

    #[\Override]
    public function fields(BulkFields $fields): void
    {
        $fields->property(self::PROPERTY, 'yiggle_hive.catalog.bulk.property')->required();
        $fields->valuesOf(self::PROPERTY);
    }

    #[\Override]
    public function apply(ProductEditorInterface $product, BulkInput $input): void
    {
        $code = $input->string(self::PROPERTY) ?? throw BulkRefusal::because('yiggle_hive.catalog.bulk.error.no_property');
        $product->setValue($code, $input->value($code));
    }
}
