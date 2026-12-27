<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Form\Domain\FieldType\AdminFieldTypeInterface;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsBlockType;
use Yiggle\Hive\Shared\Application\Money\SiteCurrency;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;
use Yiggle\Hive\Shop\Application\Shipping\ShippingServices;
use Yiggle\Hive\Shop\Domain\DeliveryWay;

/**
 * @internal
 */
final readonly class DeliveryMethodForm implements AdminFormInterface
{
    private const string LABEL = 'yiggle_hive.shop.delivery.';

    public function __construct(
        private SiteCurrency $site,
        private ShippingServices $shipping,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return ShopAdminKeys::RESOURCE_KEY_DELIVERY;
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $form->text('name', self::LABEL . 'name')->required()->colspan(12)->help(self::LABEL . 'name_info');
        $form->singleSelect('way', self::LABEL . 'way.label')->colspan(6)->defaultValue(DeliveryWay::Send->value)->choices([
            DeliveryWay::Send->value => self::LABEL . 'way.send',
            DeliveryWay::PickUp->value => self::LABEL . 'way.pick_up',
        ]);
        $form->switch('active', self::LABEL . 'active')->colspan(6)->param('default_value', true);
        $form->blocks('rates', self::LABEL . 'rates')
            ->visibleIf(\sprintf('way != "%s"', DeliveryWay::PickUp->value))
            ->help(self::LABEL . 'rates_info')
            ->translatedParam('add_button_text', self::LABEL . 'add_rate')
            ->blockType('rate', self::LABEL . 'rate', $this->buildRate(...));
        if ($this->shipping->exist()) {
            $form->singleSelect('shipping', self::LABEL . 'shipping')->colspan(12)
                ->visibleIf(\sprintf('way != "%s"', DeliveryWay::PickUp->value))
                ->help(self::LABEL . 'shipping_info')
                ->choicesFrom(ShippingOptionValuesProvider::class);
        }
        $form->singleSelect('taxCategory', self::LABEL . 'tax')->colspan(6)
            ->visibleIf(\sprintf('way != "%s"', DeliveryWay::PickUp->value))
            ->help(self::LABEL . 'tax_info')
            ->choicesFrom(DeliveryTaxValuesProvider::class);
        $form->switch('beforePayment', self::LABEL . 'before_payment')->colspan(12)->help(self::LABEL . 'before_payment_info');
        $form->number('position', self::LABEL . 'position')->colspan(6)->param('min', 0)->help(self::LABEL . 'position_info');
    }

    private function buildRate(SettingsBlockType $rate): void
    {
        $rate->preview('countries', 'price');
        $rate->select('countries', self::LABEL . 'countries')->colspan(12)->help(self::LABEL . 'countries_info')->choicesFrom(DeliveryCountryValuesProvider::class);
        $rate->field('price', AdminFieldTypeInterface::MONEY_TYPE, self::LABEL . 'price')->colspan(6)->param('currency', $this->site->currency->code);
        $rate->field('freeFrom', AdminFieldTypeInterface::MONEY_TYPE, self::LABEL . 'free_from')->colspan(6)->param('currency', $this->site->currency->code)->help(self::LABEL . 'free_from_info');
        $rate->number('maxWeight', self::LABEL . 'max_weight')->colspan(6)->param('min', 0)->param('step', '0.001')->help(self::LABEL . 'max_weight_info');
    }
}
