<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ProductFormData;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;

/**
 * A new product: its type first, as the type decides its form, then its name and article number.
 *
 * @internal
 */
final readonly class ProductAddForm implements AdminFormInterface
{
    private const string LABEL = 'yiggle_hive.catalog.product.';

    #[\Override]
    public static function key(): string
    {
        return CatalogAdminKeys::FORM_PRODUCT_ADD;
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $form->singleSelect('productType', self::LABEL . 'product_type')->required()->choicesFrom(ProductTypeValuesProvider::class);
        $form->text(ProductFormData::field(Attribute::NAME), self::LABEL . 'name')->required()->colspan(8);
        $form->text('sku', self::LABEL . 'sku')->colspan(4)->help(self::LABEL . 'sku_info');
    }
}
