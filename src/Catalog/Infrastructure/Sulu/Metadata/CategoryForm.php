<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;

/**
 * A category: its name and URL part in the form's language, and its products in the order it lists them.
 *
 * @internal
 */
final readonly class CategoryForm implements AdminFormInterface
{
    private const string LABEL = 'yiggle_hive.catalog.category.';

    #[\Override]
    public static function key(): string
    {
        return CatalogAdminKeys::RESOURCE_KEY_CATEGORIES;
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $form->text('name', self::LABEL . 'name')->required()->colspan(6);
        $form->text('slug', self::LABEL . 'slug')->colspan(6)->help(self::LABEL . 'slug_info');
        $form->number('position', self::LABEL . 'position')->colspan(6)->param('min', 0);
        $form->field('products', CatalogAdminKeys::PRODUCT_SELECTION, self::LABEL . 'products')->help(self::LABEL . 'products_info');
        AdvancedFields::add($form);
    }
}
