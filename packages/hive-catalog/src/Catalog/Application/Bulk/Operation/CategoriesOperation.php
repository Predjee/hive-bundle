<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk\Operation;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Bulk\BulkFields;
use Yiggle\Hive\Catalog\Application\Bulk\BulkInput;
use Yiggle\Hive\Catalog\Application\Bulk\BulkOperationInterface;
use Yiggle\Hive\Catalog\Application\Bulk\BulkRefusal;
use Yiggle\Hive\Catalog\Application\Bulk\ProductEditorInterface;

/**
 * Adds the products to categories or takes them out; other placements stay.
 *
 * @internal
 */
#[AsTaggedItem(priority: 20)]
final readonly class CategoriesOperation implements BulkOperationInterface
{
    private const string ACTION = 'categories_action';

    private const string CATEGORIES = 'categories_ids';

    private const string ADD = 'add';

    private const string REMOVE = 'remove';

    #[\Override]
    public static function key(): string
    {
        return 'categories';
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.catalog.bulk.categories';
    }

    #[\Override]
    public function fields(BulkFields $fields): void
    {
        $fields->fields()->singleSelect(self::ACTION, 'yiggle_hive.catalog.bulk.categories_action')->choices([
            self::ADD => 'yiggle_hive.catalog.bulk.categories_add',
            self::REMOVE => 'yiggle_hive.catalog.bulk.categories_remove',
        ])->defaultValue(self::ADD)->colspan(4);
        $fields->fields()->field(self::CATEGORIES, CatalogAdminKeys::CATEGORY_PICKER, 'yiggle_hive.catalog.product.categories')->required()->colspan(8);
    }

    #[\Override]
    public function apply(ProductEditorInterface $product, BulkInput $input): void
    {
        $categories = $input->strings(self::CATEGORIES);
        if ($categories === []) {
            throw BulkRefusal::because('yiggle_hive.catalog.bulk.error.no_category');
        }
        if ($input->string(self::ACTION) === self::REMOVE) {
            $product->removeFromCategories($categories);

            return;
        }
        $product->addToCategories($categories);
    }
}
