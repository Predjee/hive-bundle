<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;
use Yiggle\Hive\Shop\Application\Order\SoldItemsInterface;
use Yiggle\Hive\Shop\Domain\AgreementScope;

/**
 * With whom and on what: the questions that price agreements and promotions share.
 *
 * @internal
 */
final class CoveringFormFields
{
    private const string LABEL = 'yiggle_hive.shop.agreement.';

    private function __construct()
    {
    }

    public static function build(AdminFormBuilder $form): void
    {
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
    }
}
