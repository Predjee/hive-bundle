<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Discount\Domain\Model\DiscountType;
use Yiggle\Hive\Form\Domain\FieldType\AdminFieldTypeInterface;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Money\SiteCurrency;

/**
 * What a code gives, from which amount and over what. The amount field follows the kind: a percentage, or an amount in
 * the currency of the site.
 *
 * @internal
 */
final readonly class DiscountAmountFields
{
    public const string AMOUNT_FIELD_TYPE = 'hive_discount_amount';

    private const string LABEL = 'yiggle_hive.commerce.discount_codes.';

    public function __construct(
        private SiteCurrency $site,
    ) {
    }

    public function build(AdminFormBuilder $form): void
    {
        $form->singleSelect('type', self::LABEL . 'type')->required()
            ->param('display', 'pills')
            ->defaultValue(DiscountType::Percentage->value)
            ->choices([
                DiscountType::Percentage->value => self::LABEL . 'type_percentage',
                DiscountType::Fixed->value => self::LABEL . 'type_fixed',
            ]);

        $form->field('value', self::AMOUNT_FIELD_TYPE)->colspan(6)->required()
            ->param('currency', $this->site->currency->code);
        $form->field('minimum', AdminFieldTypeInterface::MONEY_TYPE, self::LABEL . 'minimum')->colspan(6)->help(self::LABEL . 'minimum_info')
            ->param('currency', $this->site->currency->code);
        $form->switch('skipsSurcharges', self::LABEL . 'skips_surcharges')->help(self::LABEL . 'skips_surcharges_info')->param('default_value', true);
    }
}
