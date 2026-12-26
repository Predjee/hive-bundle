<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Stock\StockUse;
use Yiggle\Hive\Catalog\Domain\Model\AttributeMode;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsBlockType;

/**
 * A product type: its properties in order, each required or not and set for all variants or per variant, and what its
 * variants vary in.
 *
 * @internal
 */
final readonly class ProductTypeForm implements AdminFormInterface
{
    private const string LABEL = 'yiggle_hive.catalog.setup.';

    public function __construct(
        private StockUse $stock = new StockUse(),
        #[Autowire(param: 'yiggle_hive.catalog.has_cart')]
        private bool $hasCart = true,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return CatalogAdminKeys::RESOURCE_KEY_PRODUCT_TYPES;
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $modes = [];
        foreach (AttributeMode::cases() as $mode) {
            $modes[$mode->value] = $mode->labelKey();
        }

        $form->text('label', self::LABEL . 'product_type_label')->required();
        $form->blocks('attributes', self::LABEL . 'properties')->help(self::LABEL . 'properties_info')->translatedParam('add_button_text', self::LABEL . 'add_property')
            ->blockType(CatalogAdminKeys::ATTRIBUTE_BLOCK, self::LABEL . 'property', static function (SettingsBlockType $block) use ($modes): void {
                $block->field('attribute', CatalogAdminKeys::PROPERTY_FIELD, self::LABEL . 'property')->required()->colspan(6)->choicesFrom(PropertyValuesProvider::class);
                $block->singleSelect('mode', self::LABEL . 'mode')->colspan(4)->choices($modes)->defaultValue(AttributeMode::Shared->value);
                $block->switch('required', self::LABEL . 'required')->colspan(2);
            });
        $form->select('axes', self::LABEL . 'varies_in')->choicesFrom(AxisValuesProvider::class)
            ->help(self::LABEL . 'varies_in_info')->param('max', ProductType::MAX_AXES);
        $page = $form->section('page')->title(self::LABEL . 'page');
        foreach (AttributeRole::cases() as $role) {
            if ($role === AttributeRole::GoesWith && ! $this->hasCart) {
                continue;
            }
            $page->singleSelect($role->field(), $role->labelKey())->colspan(4)->choicesFrom(RoleValuesProvider::serviceId($role));
        }
        if ($this->stock->shown) {
            $form->section('stock')->title(self::LABEL . 'stock')
                ->number('lowStockAt', self::LABEL . 'low_stock_at')->colspan(4)->help(self::LABEL . 'low_stock_at_info');
        }
        AdvancedFields::add($form);
    }
}
