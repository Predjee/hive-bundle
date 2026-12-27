<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk\Operation;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Yiggle\Hive\Catalog\Application\Bulk\BulkFields;
use Yiggle\Hive\Catalog\Application\Bulk\BulkInput;
use Yiggle\Hive\Catalog\Application\Bulk\BulkOperationInterface;
use Yiggle\Hive\Catalog\Application\Bulk\ProductEditorInterface;

/**
 * @internal
 */
#[AsTaggedItem(priority: 10)]
final readonly class ActivateOperation implements BulkOperationInterface
{
    private const string ACTIVE = 'activate_active';

    #[\Override]
    public static function key(): string
    {
        return 'activate';
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.catalog.bulk.activate';
    }

    #[\Override]
    public function fields(BulkFields $fields): void
    {
        $fields->fields()->switch(self::ACTIVE, 'yiggle_hive.catalog.bulk.active');
    }

    #[\Override]
    public function apply(ProductEditorInterface $product, BulkInput $input): void
    {
        $product->activate($input->bool(self::ACTIVE));
    }
}
