<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsBlockType;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;
use Yiggle\Hive\Shop\Application\Order\SoldItemsInterface;
use Yiggle\Hive\Shop\Domain\AgreementScope;

/**
 * With whom, on what, and what it costs then.
 *
 * @internal
 */
final readonly class PriceAgreementForm implements AdminFormInterface
{
    private const string LABEL = 'yiggle_hive.shop.agreement.';

    #[\Override]
    public static function key(): string
    {
        return ShopAdminKeys::RESOURCE_KEY_AGREEMENTS;
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $form->text('name', self::LABEL . 'name')->required()->colspan(12)->help(self::LABEL . 'name_info');
        $form->singleSelect('group', self::LABEL . 'group')->colspan(6)->defaultValue(ShopAdminKeys::AGREEMENT_WITH_EVERYBODY)
            ->help(self::LABEL . 'group_info')
            ->choicesFrom(BuyerGroupValuesProvider::class);
        $form->singleSelect('scope', self::LABEL . 'scope.label')->colspan(6)->defaultValue(AgreementScope::Everything->value)->choices([
            AgreementScope::Everything->value => self::LABEL . 'scope.everything',
            AgreementScope::Collections->value => self::LABEL . 'scope.collections',
            AgreementScope::Products->value => self::LABEL . 'scope.products',
        ]);
        $form->select('collections', self::LABEL . 'collections')->colspan(12)
            ->visibleIf(\sprintf('scope == "%s"', AgreementScope::Collections->value))
            ->help(self::LABEL . 'collections_info')
            ->choicesFrom(ProductCollectionValuesProvider::class);
        $form->field('products', SoldItemsInterface::SELECTION, self::LABEL . 'products')->colspan(12)
            ->visibleIf(\sprintf('scope == "%s"', AgreementScope::Products->value));
        $form->blocks('steps', self::LABEL . 'steps')->required()
            ->help(self::LABEL . 'steps_info')
            ->translatedParam('add_button_text', self::LABEL . 'add_step')
            ->blockType('step', self::LABEL . 'step', static function (SettingsBlockType $step): void {
                $step->preview('from', 'value');
                $step->number('from', self::LABEL . 'from')->colspan(6)->defaultValue(1)->param('min', 1);
                $step->text('value', self::LABEL . 'value')->colspan(6)->help(self::LABEL . 'value_info');
            });
        $form->switch('active', self::LABEL . 'active')->colspan(12)->param('default_value', true);
    }
}
